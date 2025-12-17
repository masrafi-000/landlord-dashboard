<?php
/**
 * Tenant Integrity Systems™ - Membership Manager
 * File: tenant-integrity/includes/class-membership-manager.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Membership_Manager {
    
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'ti_memberships';
    }
    
    /**
     * Get Membership by Landlord ID
     */
    public function get_membership($landlord_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE landlord_id = %d ORDER BY id DESC LIMIT 1",
            $landlord_id
        ));
    }

    /**
     * Get Membership by Stripe Subscription ID
     */
    public function get_membership_by_subscription_id($subscription_id) {
        global $wpdb;

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE stripe_subscription_id = %s LIMIT 1",
            $subscription_id
        ));
    }
    
    /**
     * Create Membership
     */
    public function create_membership($landlord_id, $data = array()) {
        global $wpdb;
        
        $insert_data = array(
            'landlord_id' => intval($landlord_id),
            'property_count' => isset($data['property_count']) ? intval($data['property_count']) : 1,
            'stripe_customer_id' => isset($data['stripe_customer_id']) ? sanitize_text_field($data['stripe_customer_id']) : null,
            'stripe_subscription_id' => isset($data['stripe_subscription_id']) ? sanitize_text_field($data['stripe_subscription_id']) : null,
            'subscription_status' => isset($data['subscription_status']) ? sanitize_text_field($data['subscription_status']) : 'pending',
            'plan_type' => isset($data['plan_type']) ? sanitize_text_field($data['plan_type']) : 'basic',
            'billing_cycle' => isset($data['billing_cycle']) ? sanitize_text_field($data['billing_cycle']) : 'monthly',
            'total_amount' => isset($data['total_amount']) ? floatval($data['total_amount']) : 0.00
        );
        
        $result = $wpdb->insert($this->table_name, $insert_data);
        
        if ($result) {
            ti_log_activity('Membership created', array('landlord_id' => $landlord_id));
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Update Membership
     */
    public function update_membership($landlord_id, $data) {
        global $wpdb;
        
        $update_data = array();
        
        $allowed_fields = array(
            'property_count',
            'stripe_customer_id',
            'stripe_subscription_id',
            'subscription_status',
            'plan_type',
            'billing_cycle',
            'next_billing_date',
            'total_amount'
        );
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $update_data[$field] = sanitize_text_field($data[$field]);
            }
        }
        
        if (empty($update_data)) {
            return false;
        }
        
        $result = $wpdb->update(
            $this->table_name,
            $update_data,
            array('landlord_id' => $landlord_id)
        );
        
        if ($result !== false) {
            ti_log_activity('Membership updated', array('landlord_id' => $landlord_id, 'data' => $data));
            
            // Update user meta
            if (isset($data['subscription_status'])) {
                update_user_meta($landlord_id, 'ti_membership_status', $data['subscription_status']);
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Activate Membership (After Payment)
     */
    public function activate_membership($landlord_id, $stripe_data) {
        $update_data = array(
            'stripe_customer_id' => $stripe_data['customer_id'],
            'stripe_subscription_id' => $stripe_data['subscription_id'],
            'subscription_status' => 'active',
            'total_amount' => $stripe_data['amount'],
            'next_billing_date' => date('Y-m-d H:i:s', $stripe_data['next_billing_timestamp'])
        );
        
        $result = $this->update_membership($landlord_id, $update_data);
        
        if ($result) {
            // Update user meta to allow dashboard access
            update_user_meta($landlord_id, 'ti_membership_status', 'active');
            update_user_meta($landlord_id, 'ti_subscription_required', false);
            
            // Send welcome email
            $this->send_welcome_email($landlord_id);
            
            ti_log_activity('Membership activated', array('landlord_id' => $landlord_id));
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Cancel Membership
     */
    public function cancel_membership($landlord_id) {
        $update_data = array(
            'subscription_status' => 'canceled'
        );
        
        $result = $this->update_membership($landlord_id, $update_data);
        
        if ($result) {
            update_user_meta($landlord_id, 'ti_membership_status', 'canceled');
            
            // Revert user role from landlord back to subscriber
            $user = get_userdata($landlord_id);
            if ($user) {
                ti_log_activity('Cancel membership: user roles before change', array('landlord_id' => $landlord_id, 'roles' => (array) $user->roles));
                
                if (in_array('landlord', (array) $user->roles)) {
                    $user->remove_role('landlord');
                    $user->add_role('subscriber');
                    
                    // Clear cache
                    if (function_exists('clean_user_cache')) {
                        clean_user_cache($landlord_id);
                    }
                    
                    $user_after = get_userdata($landlord_id);
                    ti_log_activity('Cancel membership: user roles after change', array('landlord_id' => $landlord_id, 'roles' => (array) $user_after->roles));
                }
            }
            
            ti_log_activity('Membership canceled', array('landlord_id' => $landlord_id));
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if Can Add Property
     */
    public function can_add_property($landlord_id) {
        $property_count = ti_get_landlord_property_count($landlord_id);
        $membership = $this->get_membership($landlord_id);
        
        if (!$membership) {
            return false;
        }
        
        // Check if subscription is active
        if (!in_array($membership->subscription_status, array('active', 'trialing'))) {
            return false;
        }
        
        // First property is always allowed
        if ($property_count === 0) {
            return true;
        }
        
        // Check if user has paid for additional properties
        return $property_count < $membership->property_count;
    }
    
    /**
     * Get Required Payment for Additional Property
     */
    public function get_additional_property_cost() {
        // Base cost for additional property slot
        return apply_filters('ti_additional_property_cost', 29.99);
    }
    
    /**
     * Add Property Slot
     */
    public function add_property_slot($landlord_id, $stripe_data) {
        $membership = $this->get_membership($landlord_id);
        
        if (!$membership) {
            return false;
        }
        
        $new_property_count = $membership->property_count + 1;
        
        $update_data = array(
            'property_count' => $new_property_count,
            'total_amount' => floatval($membership->total_amount) + floatval($stripe_data['amount'])
        );
        
        $result = $this->update_membership($landlord_id, $update_data);
        
        if ($result) {
            ti_log_activity('Property slot added', array(
                'landlord_id' => $landlord_id,
                'new_count' => $new_property_count
            ));
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Get Membership Status Badge
     */
    public function get_status_badge($status) {
        $badges = array(
            'active' => '<span class="ti-badge ti-badge-success">Active</span>',
            'trialing' => '<span class="ti-badge ti-badge-info">Trial</span>',
            'past_due' => '<span class="ti-badge ti-badge-warning">Past Due</span>',
            'canceled' => '<span class="ti-badge ti-badge-danger">Canceled</span>',
            'paused' => '<span class="ti-badge ti-badge-secondary">Paused</span>',
            'pending' => '<span class="ti-badge ti-badge-secondary">Pending</span>'
        );
        
        return isset($badges[$status]) ? $badges[$status] : $badges['pending'];
    }
    
    /**
     * Send Welcome Email
     */
    private function send_welcome_email($landlord_id) {
        $user = get_userdata($landlord_id);
        $dashboard_url = ti_get_dashboard_url();
        
        $subject = 'Welcome to Tenant Integrity Systems™';
        
        $message = '<h2>Welcome to Tenant Integrity Systems™!</h2>';
        $message .= '<p>Hi ' . esc_html($user->display_name) . ',</p>';
        $message .= '<p>Thank you for subscribing! Your account is now active and you can start managing your properties.</p>';
        $message .= '<h3>What\'s Next?</h3>';
        $message .= '<ul>';
        $message .= '<li>Add your first property to get started</li>';
        $message .= '<li>Invite applicants with the 7-day Integrity Assessment™</li>';
        $message .= '<li>Activate Monthly Integrity Shield™ for existing tenants</li>';
        $message .= '<li>Access professional integrity reports</li>';
        $message .= '</ul>';
        $message .= '<p><a href="' . esc_url($dashboard_url) . '" style="display: inline-block; padding: 12px 24px; background: #2E5C8A; color: white; text-decoration: none; border-radius: 6px;">Access Your Dashboard</a></p>';
        $message .= '<p>If you have any questions, our support team is here to help!</p>';
        $message .= '<p>Best regards,<br>The Tenant Integrity Systems™ Team</p>';
        
        ti_send_email($user->user_email, $subject, $message);
    }
    
    /**
     * Get Membership Summary
     */
    public function get_summary($landlord_id) {
        $membership = $this->get_membership($landlord_id);
        
        if (!$membership) {
            return null;
        }
        
        $property_count = ti_get_landlord_property_count($landlord_id);
        
        return array(
            'membership' => $membership,
            'current_properties' => $property_count,
            'available_slots' => $membership->property_count - $property_count,
            'can_add_property' => $this->can_add_property($landlord_id),
            'next_billing_date' => $membership->next_billing_date,
            'status' => $membership->subscription_status,
            'status_badge' => $this->get_status_badge($membership->subscription_status)
        );
    }
}

// AJAX Handler: Check Membership
function ti_ajax_check_membership() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $landlord_id = ti_get_current_landlord_id();
    $manager = new TI_Membership_Manager();
    
    $summary = $manager->get_summary($landlord_id);
    
    if ($summary) {
        wp_send_json_success($summary);
    } else {
        wp_send_json_error(array('message' => 'No membership found'));
    }
}

// AJAX Handler: Create Subscription Checkout
function ti_ajax_create_subscription_checkout() {
    ti_verify_ajax_nonce();
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Please login first'));
    }
    
    $user_id = get_current_user_id();
    $plan_type = sanitize_text_field($_POST['plan_type'] ?? 'pro');
    $price = floatval($_POST['price'] ?? 49.99);
    
    // Use configured Stripe Price ID if available for the selected plan
    $price_id = function_exists('ti_get_stripe_price_id') ? ti_get_stripe_price_id($plan_type) : '';

    $stripe_integration = new TI_Stripe_Integration();
    $checkout_url = $stripe_integration->create_checkout_session($user_id, false, $plan_type, $price, $price_id);
    
    if ($checkout_url) {
        wp_send_json_success(array('checkout_url' => $checkout_url));
    } else {
        wp_send_json_error(array('message' => 'Failed to create checkout session'));
    }
}

// AJAX Handler: Create Subscription using on-site payment (PaymentMethod)
function ti_ajax_create_subscription_with_payment() {
    ti_verify_ajax_nonce();

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Please login first'));
    }

    $user_id = get_current_user_id();
    $plan_type = sanitize_text_field($_POST['plan_type'] ?? 'pro');
    $payment_method = sanitize_text_field($_POST['payment_method'] ?? '');

    if (empty($payment_method)) {
        wp_send_json_error(array('message' => 'Missing payment method'));
    }

    $price_id = function_exists('ti_get_stripe_price_id') ? ti_get_stripe_price_id($plan_type) : '';

    $stripe = new TI_Stripe_Integration();
    $result = $stripe->create_subscription_with_payment_method($user_id, $price_id, $payment_method, $plan_type);

    if (!$result || empty($result['success'])) {
        wp_send_json_error(array('message' => $result['error'] ?? 'Failed to create subscription'));
    }

    wp_send_json_success($result);
}

// AJAX Handler: Confirm subscription after client-side SCA handling
function ti_ajax_confirm_subscription() {
    ti_verify_ajax_nonce();

    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Please login first'));
    }

    $subscription_id = sanitize_text_field($_POST['subscription_id'] ?? '');
    if (empty($subscription_id)) {
        wp_send_json_error(array('message' => 'Missing subscription id'));
    }

    $stripe = new TI_Stripe_Integration();
    $sub = $stripe->get_subscription($subscription_id);
    if (!$sub) {
        wp_send_json_error(array('message' => 'Could not fetch subscription'));
    }

    if (in_array($sub['status'], array('active', 'trialing'))) {
        // Activate membership server-side (reuse create_subscription_with_payment_method logic is already activating on success)
        wp_send_json_success(array('message' => 'Subscription active'));
    }

    wp_send_json_error(array('message' => 'Subscription not active yet'));
}