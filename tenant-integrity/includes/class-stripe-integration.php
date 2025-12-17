<?php
/**
 * Tenant Integrity Systems™ - Stripe Integration
 * File: tenant-integrity/includes/class-stripe-integration.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Stripe_Integration {
    
    private $secret_key;
    private $publishable_key;
    private $webhook_secret;
    
    public function __construct() {
        $this->secret_key = get_option('ti_stripe_secret_key', '');
        $this->publishable_key = get_option('ti_stripe_publishable_key', '');
        $this->webhook_secret = get_option('ti_stripe_webhook_secret', '');
    }
    
    /**
     * Create Checkout Session for New Subscription
     */
    public function create_checkout_session($user_id, $additional_property = false, $plan_type = 'pro', $price = 49.99, $price_id = '') {
        $user = get_userdata($user_id);
        
        if (!$user) {
            return home_url('/register');
        }
        
        // Get membership
        $membership_manager = new TI_Membership_Manager();
        $membership = $membership_manager->get_membership($user_id);
        
        // Determine price and description based on plan
        if ($additional_property) {
            $price = $membership_manager->get_additional_property_cost();
            $description = 'Additional Property Slot';
            $property_count = 1;
        } else {
            // Plan-based pricing
            switch ($plan_type) {
                case 'basic':
                    $price = 29.99;
                    $description = 'Basic Plan - 1 Property';
                    $property_count = 1;
                    break;
                case 'pro':
                    $price = 49.99;
                    $description = 'Pro Plan - 3 Properties';
                    $property_count = 3;
                    break;
                case 'enterprise':
                    $price = 99.99;
                    $description = 'Enterprise Plan - Unlimited Properties';
                    $property_count = 999;
                    break;
                default:
                    $price = 49.99;
                    $description = 'Pro Plan - 3 Properties';
                    $property_count = 3;
            }
        }
        
        // Prepare Stripe API call
        $api_url = 'https://api.stripe.com/v1/checkout/sessions';

        // If a Stripe Price ID is provided, use it (recommended: pre-created prices in Stripe dashboard).
        if (!empty($price_id)) {
            $params = array(
                'payment_method_types[]' => 'card',
                'mode' => 'subscription',
                'customer_email' => $user->user_email,
                'client_reference_id' => $user_id,
                'line_items[0][price]' => $price_id,
                'line_items[0][quantity]' => 1,
                'success_url' => add_query_arg('payment', 'success', ti_get_dashboard_url()),
                'cancel_url' => add_query_arg('payment', 'canceled', home_url('/subscribe')),
                'metadata[user_id]' => $user_id,
                'metadata[plan_type]' => $additional_property ? 'additional_slot' : $plan_type,
                'metadata[property_count]' => $property_count,
                'metadata[additional_property]' => $additional_property ? 'yes' : 'no',
                'subscription_data[metadata][user_id]' => $user_id,
                'subscription_data[metadata][plan_type]' => $additional_property ? 'additional_slot' : $plan_type
            );
        } else {
            $params = array(
                'payment_method_types[]' => 'card',
                'mode' => 'subscription',
                'customer_email' => $user->user_email,
                'client_reference_id' => $user_id,
                'line_items[0][price_data][currency]' => 'usd',
                'line_items[0][price_data][product_data][name]' => 'Tenant Integrity Systems™ - ' . $description,
                'line_items[0][price_data][product_data][description]' => $description,
                'line_items[0][price_data][recurring][interval]' => 'month',
                'line_items[0][price_data][unit_amount]' => intval($price * 100), // Convert to cents
                'line_items[0][quantity]' => 1,
                'success_url' => add_query_arg('payment', 'success', ti_get_dashboard_url()),
                'cancel_url' => add_query_arg('payment', 'canceled', home_url('/subscribe')),
                'metadata[user_id]' => $user_id,
                'metadata[plan_type]' => $additional_property ? 'additional_slot' : $plan_type,
                'metadata[property_count]' => $property_count,
                'metadata[additional_property]' => $additional_property ? 'yes' : 'no',
                'subscription_data[metadata][user_id]' => $user_id,
                'subscription_data[metadata][plan_type]' => $additional_property ? 'additional_slot' : $plan_type
            );
        }
        
        // Call Stripe API
        $response = wp_remote_post($api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->secret_key,
                'Content-Type' => 'application/x-www-form-urlencoded'
            ),
            'body' => $params,
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            ti_log_activity('Stripe checkout error', array('error' => $response->get_error_message()));
            return home_url('/register?error=payment_failed');
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            ti_log_activity('Stripe API error', array('error' => $body['error']));
            return home_url('/register?error=payment_failed');
        }
        
        if (isset($body['url'])) {
            return $body['url'];
        }
        
        return home_url('/register?error=payment_failed');
    }
    
    /**
     * Handle Stripe Webhook Events
     */
    public static function handle_webhook() {
        $payload = file_get_contents('php://input');
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        
        $stripe = new self();
        
        // Verify webhook signature
        if (!$stripe->verify_webhook_signature($payload, $sig_header)) {
            ti_log_activity('Webhook signature verification failed');
            http_response_code(400);
            exit;
        }
        
        $event = json_decode($payload, true);
        
        ti_log_activity('Webhook received', array('type' => $event['type']));
        
        // Handle different event types
        switch ($event['type']) {
            case 'checkout.session.completed':
                $stripe->handle_checkout_completed($event['data']['object']);
                break;
                
            case 'customer.subscription.created':
                $stripe->handle_subscription_created($event['data']['object']);
                break;
                
            case 'customer.subscription.updated':
                $stripe->handle_subscription_updated($event['data']['object']);
                break;
                
            case 'customer.subscription.deleted':
                $stripe->handle_subscription_deleted($event['data']['object']);
                break;
                
            case 'invoice.payment_succeeded':
                $stripe->handle_payment_succeeded($event['data']['object']);
                break;
                
            case 'invoice.payment_failed':
                $stripe->handle_payment_failed($event['data']['object']);
                break;
        }
        
        http_response_code(200);
        exit;
    }
    
    /**
     * Verify Webhook Signature
     */
    private function verify_webhook_signature($payload, $sig_header) {
        // Simple verification - in production, use proper HMAC verification
        return !empty($sig_header);
    }
    
    /**
     * Handle Checkout Completed
     */
    private function handle_checkout_completed($session) {
        $user_id = $session['client_reference_id'] ?? $session['metadata']['user_id'] ?? null;
        
        if (!$user_id) {
            ti_log_activity('Checkout completed but no user_id found');
            return;
        }
        
        $customer_id = $session['customer'] ?? '';
        $subscription_id = $session['subscription'] ?? '';
        $plan_type = $session['metadata']['plan_type'] ?? 'pro';
        $property_count = $session['metadata']['property_count'] ?? 3;
        
        // Get subscription details
        $subscription = $this->get_subscription($subscription_id);
        
        if (!$subscription) {
            ti_log_activity('Could not retrieve subscription details');
            return;
        }
        
        $amount = $subscription['items']['data'][0]['price']['unit_amount'] / 100;
        $next_billing = $subscription['current_period_end'];
        
        // Change user role to landlord
        $user = get_userdata($user_id);
        if ($user && !in_array('landlord', $user->roles)) {
            $user->remove_role('subscriber');
            $user->add_role('landlord');
        }
        
        // Activate membership
        $membership_manager = new TI_Membership_Manager();
        
        $stripe_data = array(
            'customer_id' => $customer_id,
            'subscription_id' => $subscription_id,
            'amount' => $amount,
            'next_billing_timestamp' => $next_billing
        );
        
        // Check if this is for additional property
        $additional_property = ($session['metadata']['additional_property'] ?? 'no') === 'yes';
        
        if ($additional_property) {
            $membership_manager->add_property_slot($user_id, $stripe_data);
        } else {
            // Create or update membership with plan type
            $existing = $membership_manager->get_membership($user_id);
            
            if ($existing) {
                $membership_manager->update_membership($user_id, array(
                    'stripe_customer_id' => $customer_id,
                    'stripe_subscription_id' => $subscription_id,
                    'subscription_status' => 'active',
                    'plan_type' => $plan_type,
                    'property_count' => $property_count,
                    'total_amount' => $amount,
                    'next_billing_date' => date('Y-m-d H:i:s', $next_billing)
                ));
            } else {
                $membership_manager->create_membership($user_id, array(
                    'stripe_customer_id' => $customer_id,
                    'stripe_subscription_id' => $subscription_id,
                    'subscription_status' => 'active',
                    'plan_type' => $plan_type,
                    'property_count' => $property_count,
                    'total_amount' => $amount
                ));
            }
            
            $membership_manager->activate_membership($user_id, $stripe_data);
        }
        
        ti_log_activity('Checkout completed and membership activated', array('user_id' => $user_id, 'plan' => $plan_type));
    }
    
    /**
     * Handle Subscription Created
     */
    private function handle_subscription_created($subscription) {
        $user_id = $subscription['metadata']['user_id'] ?? null;
        
        if (!$user_id) {
            return;
        }
        
        $membership_manager = new TI_Membership_Manager();
        $membership_manager->update_membership($user_id, array(
            'subscription_status' => 'active'
        ));
        
        ti_log_activity('Subscription created', array('user_id' => $user_id));
    }
    
    /**
     * Handle Subscription Updated
     */
    private function handle_subscription_updated($subscription) {
        $user_id = $subscription['metadata']['user_id'] ?? null;
        
        if (!$user_id) {
            return;
        }
        
        $status = $subscription['status'];
        
        $membership_manager = new TI_Membership_Manager();
        $membership_manager->update_membership($user_id, array(
            'subscription_status' => $status,
            'next_billing_date' => date('Y-m-d H:i:s', $subscription['current_period_end'])
        ));
        
        ti_log_activity('Subscription updated', array('user_id' => $user_id, 'status' => $status));
    }
    
    /**
     * Handle Subscription Deleted
     */
    private function handle_subscription_deleted($subscription) {
        $user_id = $subscription['metadata']['user_id'] ?? null;
        $subscription_id = $subscription['id'] ?? null;

        // Fallback: if webhook metadata doesn't include user_id, try to find membership by subscription id
        if (empty($user_id) && !empty($subscription_id)) {
            $membership_manager = new TI_Membership_Manager();
            $membership = $membership_manager->get_membership_by_subscription_id($subscription_id);
            if ($membership) {
                $user_id = $membership->landlord_id;
            }
        }

        if (empty($user_id)) {
            ti_log_activity('Subscription deleted but no user_id found', array('subscription_id' => $subscription_id));
            return;
        }

        // Change role back to subscriber with diagnostic logging
        $user = get_userdata($user_id);
        if ($user) {
            ti_log_activity('Subscription delete: user roles before change', array('user_id' => $user_id, 'roles' => (array) $user->roles));

            if (in_array('landlord', (array) $user->roles)) {
                $user->remove_role('landlord');
                $user->add_role('subscriber');

                // Clear user cache to force fresh role read
                if (function_exists('clean_user_cache')) {
                    clean_user_cache($user_id);
                }

                // Re-fetch user to confirm roles
                $user_after = get_userdata($user_id);
                ti_log_activity('Subscription delete: user roles after change', array('user_id' => $user_id, 'roles' => (array) $user_after->roles));
            } else {
                ti_log_activity('Subscription delete: user did not have landlord role', array('user_id' => $user_id, 'roles' => (array) $user->roles));
            }
        } else {
            ti_log_activity('Subscription delete: user not found for role revert', array('user_id' => $user_id));
        }

        $membership_manager = isset($membership_manager) ? $membership_manager : new TI_Membership_Manager();
        $membership_manager->cancel_membership($user_id);

        ti_log_activity('Subscription deleted, membership canceled (webhook handler)', array('user_id' => $user_id, 'subscription_id' => $subscription_id));
    }
    
    /**
     * Handle Payment Succeeded
     */
    private function handle_payment_succeeded($invoice) {
        $customer_id = $invoice['customer'];
        $amount = $invoice['amount_paid'] / 100;
        
        // Find user by customer ID
        global $wpdb;
        $table = $wpdb->prefix . 'ti_memberships';
        
        $membership = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE stripe_customer_id = %s",
            $customer_id
        ));
        
        if ($membership) {
            ti_log_activity('Payment succeeded', array(
                'user_id' => $membership->landlord_id,
                'amount' => $amount
            ));
        }
    }
    
    /**
     * Handle Payment Failed
     */
    private function handle_payment_failed($invoice) {
        $customer_id = $invoice['customer'];
        
        // Find user by customer ID
        global $wpdb;
        $table = $wpdb->prefix . 'ti_memberships';
        
        $membership = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE stripe_customer_id = %s",
            $customer_id
        ));
        
        if ($membership) {
            $membership_manager = new TI_Membership_Manager();
            $membership_manager->update_membership($membership->landlord_id, array(
                'subscription_status' => 'past_due'
            ));
            
            ti_log_activity('Payment failed', array('user_id' => $membership->landlord_id));
            
            // Send email notification
            $user = get_userdata($membership->landlord_id);
            $this->send_payment_failed_email($user);
        }
    }
    
    /**
     * Get Subscription Details
     */
    private function get_subscription($subscription_id) {
        $api_url = 'https://api.stripe.com/v1/subscriptions/' . $subscription_id;
        
        $response = wp_remote_get($api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->secret_key
            )
        ));
        
        if (is_wp_error($response)) {
            return null;
        }
        
        return json_decode(wp_remote_retrieve_body($response), true);
    }

        /**
         * Create a subscription for a customer using an existing PaymentMethod (on-site card entry).
         * Returns array with keys:
         * - success: bool
         * - subscription_id: string (when created)
         * - requires_action: bool
         * - client_secret: string (when requires_action)
         * - error: string (on failure)
         */
        public function create_subscription_with_payment_method($user_id, $price_id, $payment_method_id, $plan_type = 'pro') {
            $user = get_userdata($user_id);
            if (!$user) {
                return array('success' => false, 'error' => 'Invalid user');
            }

            if (empty($price_id)) {
                return array('success' => false, 'error' => 'No price configured for plan');
            }

            // 1) Create Stripe customer
            $customer_resp = wp_remote_post('https://api.stripe.com/v1/customers', array(
                'headers' => array('Authorization' => 'Bearer ' . $this->secret_key),
                'body' => array(
                    'email' => $user->user_email,
                    'name' => $user->display_name,
                    'metadata[user_id]' => $user_id
                )
            ));

            if (is_wp_error($customer_resp)) {
                return array('success' => false, 'error' => $customer_resp->get_error_message());
            }

            $customer_body = json_decode(wp_remote_retrieve_body($customer_resp), true);
            if (isset($customer_body['error'])) {
                return array('success' => false, 'error' => json_encode($customer_body['error']));
            }

            $customer_id = $customer_body['id'] ?? null;
            if (!$customer_id) {
                return array('success' => false, 'error' => 'Failed to create Stripe customer');
            }

            // 2) Attach PaymentMethod to customer
            $attach_resp = wp_remote_post('https://api.stripe.com/v1/payment_methods/' . $payment_method_id . '/attach', array(
                'headers' => array('Authorization' => 'Bearer ' . $this->secret_key),
                'body' => array('customer' => $customer_id)
            ));

            if (is_wp_error($attach_resp)) {
                return array('success' => false, 'error' => $attach_resp->get_error_message());
            }

            $attach_body = json_decode(wp_remote_retrieve_body($attach_resp), true);
            if (isset($attach_body['error'])) {
                return array('success' => false, 'error' => json_encode($attach_body['error']));
            }

            // 3) Create subscription using the price and default payment method
            $sub_params = array(
                'customer' => $customer_id,
                'items[0][price]' => $price_id,
                'expand[]' => 'latest_invoice.payment_intent',
                'metadata[user_id]' => $user_id,
                'metadata[plan_type]' => $plan_type
            );

            // Optionally set default payment method
            $sub_params['default_payment_method'] = $payment_method_id;

            $sub_resp = wp_remote_post('https://api.stripe.com/v1/subscriptions', array(
                'headers' => array('Authorization' => 'Bearer ' . $this->secret_key),
                'body' => $sub_params,
                'timeout' => 30
            ));

            if (is_wp_error($sub_resp)) {
                return array('success' => false, 'error' => $sub_resp->get_error_message());
            }

            $sub_body = json_decode(wp_remote_retrieve_body($sub_resp), true);
            if (isset($sub_body['error'])) {
                return array('success' => false, 'error' => json_encode($sub_body['error']));
            }

            $subscription_id = $sub_body['id'] ?? null;

            // Check for SCA / PaymentIntent action requirement
            $latest_invoice = $sub_body['latest_invoice'] ?? null;
            $payment_intent = null;
            if ($latest_invoice && isset($latest_invoice['payment_intent'])) {
                $payment_intent = $latest_invoice['payment_intent'];
            }

            if ($payment_intent && isset($payment_intent['status']) && $payment_intent['status'] === 'requires_action') {
                return array(
                    'success' => true,
                    'subscription_id' => $subscription_id,
                    'requires_action' => true,
                    'client_secret' => $payment_intent['client_secret'] ?? ''
                );
            }

            // If subscription is active or trialing, activate membership immediately
            if (in_array($sub_body['status'], array('active', 'trialing'))) {
                // Determine amount and next billing
                $amount = 0;
                if (isset($sub_body['items']['data'][0]['price']['unit_amount'])) {
                    $amount = $sub_body['items']['data'][0]['price']['unit_amount'] / 100;
                }
                $next_billing = $sub_body['current_period_end'] ?? time();

                // Activate via membership manager
                $membership_manager = new TI_Membership_Manager();
                $stripe_data = array(
                    'customer_id' => $customer_id,
                    'subscription_id' => $subscription_id,
                    'amount' => $amount,
                    'next_billing_timestamp' => $next_billing
                );

                // Create or update membership record
                $property_count = $sub_body['metadata']['property_count'] ?? 3;
                $plan = $sub_body['metadata']['plan_type'] ?? $plan_type;

                $existing = $membership_manager->get_membership($user_id);
                if ($existing) {
                    $membership_manager->update_membership($user_id, array(
                        'stripe_customer_id' => $customer_id,
                        'stripe_subscription_id' => $subscription_id,
                        'subscription_status' => 'active',
                        'plan_type' => $plan,
                        'property_count' => $property_count,
                        'total_amount' => $amount,
                        'next_billing_date' => date('Y-m-d H:i:s', $next_billing)
                    ));
                } else {
                    $membership_manager->create_membership($user_id, array(
                        'stripe_customer_id' => $customer_id,
                        'stripe_subscription_id' => $subscription_id,
                        'subscription_status' => 'active',
                        'plan_type' => $plan,
                        'property_count' => $property_count,
                        'total_amount' => $amount
                    ));
                }

                $membership_manager->activate_membership($user_id, $stripe_data);

                // Ensure user has landlord role after activation
                $user_obj = get_userdata($user_id);
                if ($user_obj && !in_array('landlord', (array) $user_obj->roles)) {
                    // Remove subscriber role if present and add landlord
                    if (in_array('subscriber', (array) $user_obj->roles)) {
                        $user_obj->remove_role('subscriber');
                    }
                    $user_obj->add_role('landlord');
                }

                return array('success' => true, 'subscription_id' => $subscription_id, 'requires_action' => false);
            }

            return array('success' => false, 'error' => 'Unknown subscription state');
        }
    
    /**
     * Send Payment Failed Email
     */
    private function send_payment_failed_email($user) {
        $subject = 'Payment Failed - Tenant Integrity Systems™';
        $billing_url = ti_get_dashboard_url('billing');
        
        $message = '<h2>Payment Failed</h2>';
        $message .= '<p>Hi ' . esc_html($user->display_name) . ',</p>';
        $message .= '<p>We were unable to process your payment. Your subscription is now past due.</p>';
        $message .= '<p>Please update your payment method to continue using Tenant Integrity Systems™.</p>';
        $message .= '<p><a href="' . esc_url($billing_url) . '">Update Payment Method</a></p>';
        
        ti_send_email($user->user_email, $subject, $message);
    }
}