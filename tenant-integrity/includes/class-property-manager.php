<?php
/**
 * Tenant Integrity Systems™ - Property Manager Class
 * File: tenant-integrity/includes/class-property-manager.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Property_Manager {
    
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'ti_properties';
    }
    
    /**
     * Add New Property
     */
    public function add_property($data) {
        global $wpdb;
        
        // Validate required fields
        $required = array('street_address', 'city', 'state', 'zip_code', 'landlord_id');
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return array('success' => false, 'message' => 'Missing required field: ' . $field);
            }
        }
        
        // Check membership before adding
        $property_count = ti_get_landlord_property_count($data['landlord_id']);
        $membership_manager = new TI_Membership_Manager();
        $membership = $membership_manager->get_membership($data['landlord_id']);
        
        // First property is free, additional require payment
        if ($property_count > 0 && (!$membership || $membership->property_count <= $property_count)) {
            return array(
                'success' => false, 
                'message' => 'Additional property slot required',
                'require_payment' => true
            );
        }
        
        // Prepare data
        $insert_data = array(
            'landlord_id' => intval($data['landlord_id']),
            'street_address' => sanitize_text_field($data['street_address']),
            'city' => sanitize_text_field($data['city']),
            'state' => sanitize_text_field($data['state']),
            'zip_code' => sanitize_text_field($data['zip_code']),
            'unit_apt' => !empty($data['unit_apt']) ? sanitize_text_field($data['unit_apt']) : null,
            'status' => 'vacant',
            'membership_status' => ($property_count == 0) ? 'active' : 'pending'
        );
        
        $result = $wpdb->insert($this->table_name, $insert_data);
        
        if ($result) {
            $property_id = $wpdb->insert_id;
            
            // Update property count in user meta
            update_user_meta($data['landlord_id'], 'ti_property_count', $property_count + 1);
            
            ti_log_activity('Property added', array('property_id' => $property_id));
            
            return array(
                'success' => true, 
                'message' => 'Property added successfully',
                'property_id' => $property_id
            );
        }
        
        return array('success' => false, 'message' => 'Failed to add property');
    }
    
    /**
     * Get Properties by Landlord
     */
    public function get_properties($landlord_id, $filters = array()) {
        global $wpdb;
        
        $where = "WHERE landlord_id = %d";
        $params = array($landlord_id);
        
        // Apply filters
        if (!empty($filters['status'])) {
            $where .= " AND status = %s";
            $params[] = $filters['status'];
        }
        
        $query = "SELECT * FROM {$this->table_name} {$where} ORDER BY created_at DESC";
        
        return $wpdb->get_results($wpdb->prepare($query, $params));
    }
    
    /**
     * Get Single Property
     */
    public function get_property($property_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE id = %d",
            $property_id
        ));
    }
    
    /**
     * Update Property
     */
    public function update_property($property_id, $data) {
        global $wpdb;
        
        $update_data = array();
        
        $allowed_fields = array('street_address', 'city', 'state', 'zip_code', 'unit_apt', 'status', 'process_day');
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $update_data[$field] = sanitize_text_field($data[$field]);
            }
        }
        
        if (empty($update_data)) {
            return array('success' => false, 'message' => 'No data to update');
        }
        
        $result = $wpdb->update(
            $this->table_name,
            $update_data,
            array('id' => $property_id)
        );
        
        if ($result !== false) {
            ti_log_activity('Property updated', array('property_id' => $property_id));
            return array('success' => true, 'message' => 'Property updated successfully');
        }
        
        return array('success' => false, 'message' => 'Failed to update property');
    }
    
    /**
     * Delete Property
     */
    public function delete_property($property_id, $landlord_id) {
        global $wpdb;
        
        // Verify ownership
        $property = $this->get_property($property_id);
        if (!$property || $property->landlord_id != $landlord_id) {
            return array('success' => false, 'message' => 'Unauthorized');
        }
        
        // Check if property has active tenants/applicants
        $applicants_table = $wpdb->prefix . 'ti_applicants';
        $has_applicants = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$applicants_table} WHERE property_id = %d",
            $property_id
        ));
        
        if ($has_applicants > 0) {
            return array('success' => false, 'message' => 'Cannot delete property with active applicants/tenants');
        }
        
        $result = $wpdb->delete($this->table_name, array('id' => $property_id));
        
        if ($result) {
            // Update property count
            $property_count = ti_get_landlord_property_count($landlord_id);
            update_user_meta($landlord_id, 'ti_property_count', max(0, $property_count - 1));
            
            ti_log_activity('Property deleted', array('property_id' => $property_id));
            return array('success' => true, 'message' => 'Property deleted successfully');
        }
        
        return array('success' => false, 'message' => 'Failed to delete property');
    }
    
    /**
     * Update Property Status
     */
    public function update_status($property_id, $status, $process_day = null) {
        global $wpdb;
        
        $update_data = array('status' => $status);
        
        if ($process_day !== null) {
            $update_data['process_day'] = intval($process_day);
        }
        
        $result = $wpdb->update(
            $this->table_name,
            $update_data,
            array('id' => $property_id)
        );
        
        return $result !== false;
    }
    
    /**
     * Get Property Statistics
     */
    public function get_statistics($landlord_id) {
        global $wpdb;
        
        // Total properties
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name} WHERE landlord_id = %d",
            $landlord_id
        ));
        
        // Properties by status
        $vacant = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name} WHERE landlord_id = %d AND status = 'vacant'",
            $landlord_id
        ));
        
        $in_process = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name} WHERE landlord_id = %d AND status = 'in_process'",
            $landlord_id
        ));
        
        $tenant_active = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->table_name} WHERE landlord_id = %d AND status = 'tenant_active'",
            $landlord_id
        ));
        
        return array(
            'total' => intval($total),
            'vacant' => intval($vacant),
            'in_process' => intval($in_process),
            'tenant_active' => intval($tenant_active)
        );
    }
    
    /**
     * Validate Property Ownership
     */
    public function verify_ownership($property_id, $landlord_id) {
        global $wpdb;
        
        $property = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE id = %d AND landlord_id = %d",
            $property_id,
            $landlord_id
        ));
        
        return !empty($property);
    }
}

// AJAX Handler: Add Property
function ti_ajax_add_property() {
    // Basic security checks
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();

    // Wrap in error handler to catch warnings/notices as exceptions during development
    $old_error_handler = set_error_handler(function($severity, $message, $file, $line) {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    try {
        $landlord_id = ti_get_current_landlord_id();

        // Collect incoming data (do not trust raw input)
        $data = array(
            'landlord_id' => $landlord_id,
            'street_address' => isset($_POST['street_address']) ? wp_unslash($_POST['street_address']) : '',
            'city' => isset($_POST['city']) ? wp_unslash($_POST['city']) : '',
            'state' => isset($_POST['state']) ? wp_unslash($_POST['state']) : '',
            'zip_code' => isset($_POST['zip_code']) ? wp_unslash($_POST['zip_code']) : '',
            'unit_apt' => isset($_POST['unit_apt']) ? wp_unslash($_POST['unit_apt']) : ''
        );

        // Log incoming request for debugging (visible in debug log)
        ti_log_activity('ti_ajax_add_property_request', array('post' => array_intersect_key($data, array('street_address'=>1,'city'=>1,'state'=>1,'zip_code'=>1))));

        $manager = new TI_Property_Manager();
        $result = $manager->add_property($data);

        if (!empty($result) && isset($result['success']) && $result['success'] === true) {
            wp_send_json_success(array(
                'message' => $result['message'] ?? 'Property added',
                'property_id' => $result['property_id'] ?? 0
            ));
        }

        $error_data = array('message' => $result['message'] ?? 'Failed to add property');
        if (!empty($result) && !empty($result['require_payment'])) {
            $error_data['require_payment'] = true;
        }
        wp_send_json_error($error_data);

    } catch (Throwable $e) {
        // Log full exception for debugging
        ti_log_activity('ti_ajax_add_property_error', array('message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()));

        // Surface detailed message only when WP_DEBUG is true
        if (defined('WP_DEBUG') && WP_DEBUG) {
            wp_send_json_error(array('message' => 'Server error: ' . $e->getMessage()));
        }

        wp_send_json_error(array('message' => 'Something went wrong. Please try again.'));

    } finally {
        if ($old_error_handler !== null) {
            set_error_handler($old_error_handler);
        } else {
            restore_error_handler();
        }
    }
}

// AJAX Handler: Get Properties
function ti_ajax_get_properties() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $landlord_id = ti_get_current_landlord_id();
    
    $filters = array();
    if (!empty($_POST['status'])) {
        $filters['status'] = sanitize_text_field($_POST['status']);
    }
    
    $manager = new TI_Property_Manager();
    $properties = $manager->get_properties($landlord_id, $filters);
    
    wp_send_json_success(array('properties' => $properties));
}

// AJAX Handler: Update Property
function ti_ajax_update_property() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $property_id = intval($_POST['property_id'] ?? 0);
    $landlord_id = ti_get_current_landlord_id();
    
    $manager = new TI_Property_Manager();
    
    // Verify ownership
    if (!$manager->verify_ownership($property_id, $landlord_id)) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $data = array(
        'street_address' => $_POST['street_address'] ?? '',
        'city' => $_POST['city'] ?? '',
        'state' => $_POST['state'] ?? '',
        'zip_code' => $_POST['zip_code'] ?? '',
        'unit_apt' => $_POST['unit_apt'] ?? ''
    );
    
    $result = $manager->update_property($property_id, $data);
    
    if (!empty($result) && isset($result['success']) && $result['success'] === true) {
        wp_send_json_success(array('message' => $result['message']));
    } else {
        wp_send_json_error(array('message' => $result['message'] ?? 'Failed to update property'));
    }
}

// AJAX Handler: Delete Property
function ti_ajax_delete_property() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $property_id = intval($_POST['property_id'] ?? 0);
    $landlord_id = ti_get_current_landlord_id();
    
    $manager = new TI_Property_Manager();
    $result = $manager->delete_property($property_id, $landlord_id);
    
    if (!empty($result) && isset($result['success']) && $result['success'] === true) {
        wp_send_json_success(array('message' => $result['message']));
    } else {
        wp_send_json_error(array('message' => $result['message'] ?? 'Failed to delete property'));
    }
}

// AJAX Handler: Get Property Data
function ti_ajax_get_property_data() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $property_id = intval($_POST['property_id'] ?? 0);
    $landlord_id = ti_get_current_landlord_id();
    
    $manager = new TI_Property_Manager();
    
    // Verify ownership
    if (!$manager->verify_ownership($property_id, $landlord_id)) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $property = $manager->get_property($property_id);
    
    if ($property) {
        wp_send_json_success(array('property' => $property));
    } else {
        wp_send_json_error(array('message' => 'Property not found'));
    }
}

// AJAX Handler: Create Property Slot Checkout
function ti_ajax_create_property_slot_checkout() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $landlord_id = ti_get_current_landlord_id();
    
    $stripe_integration = new TI_Stripe_Integration();
    $checkout_url = $stripe_integration->create_checkout_session($landlord_id, true); // true = additional property
    
    if ($checkout_url) {
        wp_send_json_success(array('checkout_url' => $checkout_url));
    } else {
        wp_send_json_error(array('message' => 'Failed to create checkout session'));
    }
}

add_action('wp_ajax_ti_get_property_data', 'ti_ajax_get_property_data');
add_action('wp_ajax_ti_create_property_slot_checkout', 'ti_ajax_create_property_slot_checkout');