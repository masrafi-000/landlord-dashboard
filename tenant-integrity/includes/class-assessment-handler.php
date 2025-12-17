<?php
/**
 * Tenant Integrity Systems™ - Assessment Handler
 * File: tenant-integrity/includes/class-assessment-handler.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Assessment_Handler {
    
    private $applicants_table;
    private $assessments_table;
    
    public function __construct() {
        global $wpdb;
        $this->applicants_table = $wpdb->prefix . 'ti_applicants';
        $this->assessments_table = $wpdb->prefix . 'ti_assessments';
    }
    
    /**
     * Create Applicant & Send Invitation
     */
    public function invite_applicant($data) {
        global $wpdb;
        
        // Validate required fields
        $required = array('property_id', 'full_name', 'mobile_number');
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return array('success' => false, 'message' => 'Missing required field: ' . $field);
            }
        }
        
        // Validate property ownership
        $property = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ti_properties WHERE id = %d",
            $data['property_id']
        ));
        
        if (!$property) {
            return array('success' => false, 'message' => 'Property not found');
        }
        
        // Validate phone using helper (supports international numbers)
        if (!function_exists('ti_validate_phone_number') || !ti_validate_phone_number($data['mobile_number'])) {
            return array('success' => false, 'message' => 'Invalid phone number');
        }

        // Normalize digits-only for DB storage
        $mobile = preg_replace('/[^0-9]/', '', $data['mobile_number']);
        
        // Generate unique token
        $token = ti_generate_unique_token();
        
        // Insert applicant
        $insert_data = array(
            'property_id' => intval($data['property_id']),
            'full_name' => sanitize_text_field($data['full_name']),
            'mobile_number' => $mobile,
            'email' => !empty($data['email']) ? sanitize_email($data['email']) : null,
            'type' => 'applicant',
            'status' => 'invited',
            'unique_link_token' => $token,
            'assessment_start_date' => null
        );
        
        $result = $wpdb->insert($this->applicants_table, $insert_data);
        
        if (!$result) {
            return array('success' => false, 'message' => 'Failed to create applicant record');
        }
        
        $applicant_id = $wpdb->insert_id;
        
        // Create 7 assessment placeholders
        for ($day = 1; $day <= 7; $day++) {
            $wpdb->insert($this->assessments_table, array(
                'applicant_id' => $applicant_id,
                'day_number' => $day,
                'is_completed' => 0
            ));
        }
        
        // Generate assessment link
        $assessment_link = home_url('/assessment/?token=' . $token);
        
        // Send SMS
        $notification_handler = new TI_Notification_Handler();
        $sms_sent = $notification_handler->send_assessment_invitation(
            $applicant_id,
            $mobile,
            $data['full_name'],
            $property->street_address,
            $assessment_link
        );
        
        // Send email if provided
        if (!empty($data['email'])) {
            $notification_handler->send_assessment_email(
                $data['email'],
                $data['full_name'],
                $property->street_address,
                $assessment_link
            );
        }
        
        ti_log_activity('Applicant invited', array(
            'applicant_id' => $applicant_id,
            'property_id' => $data['property_id']
        ));
        
        // If SMS failed, include warning but still return success (applicant created)
        if (is_wp_error($sms_sent)) {
            $message = 'Applicant created but SMS failed to send: ' . $sms_sent->get_error_message();
            return array(
                'success' => true,
                'message' => $message,
                'applicant_id' => $applicant_id,
                'assessment_link' => $assessment_link,
                'sms_sent' => false
            );
        }

        return array(
            'success' => true,
            'message' => 'Invitation sent successfully! The applicant will receive an SMS shortly. Message SID: ' . esc_html($sms_sent),
            'applicant_id' => $applicant_id,
            'assessment_link' => $assessment_link,
            'sms_sent' => true
        );
    }
    
    /**
     * Get Applicant by Token
     */
    public function get_applicant_by_token($token) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->applicants_table} WHERE unique_link_token = %s",
            $token
        ));
    }
    
    /**
     * Start Assessment (First Click)
     */
    public function start_assessment($token) {
        global $wpdb;
        
        $applicant = $this->get_applicant_by_token($token);
        
        if (!$applicant) {
            return array('success' => false, 'message' => 'Invalid assessment link');
        }
        
        // Check if already started
        if ($applicant->assessment_start_date) {
            $days_passed = ti_calculate_assessment_days($applicant->assessment_start_date);
            
            // Check if expired (8+ days)
            if ($days_passed >= 8) {
                // Block applicant
                $wpdb->update(
                    $this->applicants_table,
                    array('status' => 'blocked'),
                    array('id' => $applicant->id)
                );
                
                return array('success' => false, 'message' => 'Assessment period expired');
            }
            
            return array('success' => true, 'applicant' => $applicant, 'already_started' => true);
        }
        
        // Start assessment
        $wpdb->update(
            $this->applicants_table,
            array(
                'status' => 'in_progress',
                'assessment_start_date' => current_time('mysql')
            ),
            array('id' => $applicant->id)
        );
        
        // Update property status
        $wpdb->update(
            $wpdb->prefix . 'ti_properties',
            array('status' => 'in_process', 'process_day' => 1),
            array('id' => $applicant->property_id)
        );
        
        ti_log_activity('Assessment started', array('applicant_id' => $applicant->id));
        
        return array('success' => true, 'applicant' => $applicant, 'already_started' => false);
    }
    
    /**
     * Get Current Assessment Day
     */
    public function get_current_day($applicant_id) {
        global $wpdb;
        
        $applicant = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->applicants_table} WHERE id = %d",
            $applicant_id
        ));
        
        if (!$applicant || !$applicant->assessment_start_date) {
            return 1;
        }
        
        $completed_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->assessments_table} 
            WHERE applicant_id = %d AND is_completed = 1",
            $applicant_id
        ));
        
        return min(intval($completed_count) + 1, 7);
    }
    
    /**
     * Submit Daily Assessment
     */
    public function submit_assessment($data) {
        global $wpdb;
        
        $applicant = $this->get_applicant_by_token($data['token']);
        
        if (!$applicant) {
            return array('success' => false, 'message' => 'Invalid token');
        }
        
        if ($applicant->status === 'blocked') {
            return array('success' => false, 'message' => 'Assessment expired');
        }
        
        // Get current day
        $current_day = $this->get_current_day($applicant->id);
        
        if ($current_day > 7) {
            return array('success' => false, 'message' => 'Assessment already completed');
        }
        
        // Get assessment record
        $assessment = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->assessments_table} 
            WHERE applicant_id = %d AND day_number = %d",
            $applicant->id,
            $current_day
        ));
        
        if (!$assessment) {
            return array('success' => false, 'message' => 'Assessment record not found');
        }
        
        if ($assessment->is_completed) {
            return array('success' => false, 'message' => 'Today\'s assessment already completed');
        }
        
        // Update assessment
        $wpdb->update(
            $this->assessments_table,
            array(
                'answer_1' => sanitize_textarea_field($data['answer_1'] ?? ''),
                'answer_2' => sanitize_textarea_field($data['answer_2'] ?? ''),
                'answer_3' => sanitize_textarea_field($data['answer_3'] ?? ''),
                'is_completed' => 1,
                'completed_at' => current_time('mysql'),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ),
            array('id' => $assessment->id)
        );
        
        // Update property process day
        $wpdb->update(
            $wpdb->prefix . 'ti_properties',
            array('process_day' => $current_day),
            array('id' => $applicant->property_id)
        );
        
        // Check if all 7 days completed
        $completed_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->assessments_table} 
            WHERE applicant_id = %d AND is_completed = 1",
            $applicant->id
        ));
        
        if ($completed_count >= 7) {
            // Mark as completed
            $wpdb->update(
                $this->applicants_table,
                array(
                    'status' => 'completed',
                    'assessment_end_date' => current_time('mysql')
                ),
                array('id' => $applicant->id)
            );
            
            // Update property status
            $wpdb->update(
                $wpdb->prefix . 'ti_properties',
                array('status' => 'waiting_approval'),
                array('id' => $applicant->property_id)
            );
            
            // Generate report
            $report_generator = new TI_Report_Generator();
            $report_generator->generate_assessment_report($applicant->id);
            
            ti_log_activity('Assessment completed', array('applicant_id' => $applicant->id));
            
            return array(
                'success' => true,
                'message' => 'Congratulations! You have completed all 7 days.',
                'completed' => true
            );
        }
        
        ti_log_activity('Assessment day completed', array(
            'applicant_id' => $applicant->id,
            'day' => $current_day
        ));
        
        return array(
            'success' => true,
            'message' => 'Day ' . $current_day . ' completed! Come back tomorrow.',
            'completed' => false,
            'next_day' => $current_day + 1
        );
    }
    
    /**
     * Get Applicants by Property
     */
    public function get_applicants_by_property($property_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->applicants_table} 
            WHERE property_id = %d 
            ORDER BY created_at DESC",
            $property_id
        ));
    }
    
    /**
     * Get All Applicants for Landlord
     */
    public function get_landlord_applicants($landlord_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT a.*, p.street_address, p.city, p.state 
            FROM {$this->applicants_table} a
            INNER JOIN {$wpdb->prefix}ti_properties p ON a.property_id = p.id
            WHERE p.landlord_id = %d
            ORDER BY a.created_at DESC",
            $landlord_id
        ));
    }
    
    /**
     * Approve Applicant
     */
    public function approve_applicant($applicant_id, $landlord_id) {
        global $wpdb;
        
        // Verify ownership
        $applicant = $wpdb->get_row($wpdb->prepare(
            "SELECT a.*, p.landlord_id 
            FROM {$this->applicants_table} a
            INNER JOIN {$wpdb->prefix}ti_properties p ON a.property_id = p.id
            WHERE a.id = %d",
            $applicant_id
        ));
        
        if (!$applicant || $applicant->landlord_id != $landlord_id) {
            return array('success' => false, 'message' => 'Unauthorized');
        }
        
        $wpdb->update(
            $this->applicants_table,
            array('status' => 'approved'),
            array('id' => $applicant_id)
        );
        
        ti_log_activity('Applicant approved', array('applicant_id' => $applicant_id));
        
        return array('success' => true, 'message' => 'Applicant approved successfully');
    }
    
    /**
     * Decline Applicant
     */
    public function decline_applicant($applicant_id, $landlord_id) {
        global $wpdb;
        
        // Verify ownership
        $applicant = $wpdb->get_row($wpdb->prepare(
            "SELECT a.*, p.landlord_id 
            FROM {$this->applicants_table} a
            INNER JOIN {$wpdb->prefix}ti_properties p ON a.property_id = p.id
            WHERE a.id = %d",
            $applicant_id
        ));
        
        if (!$applicant || $applicant->landlord_id != $landlord_id) {
            return array('success' => false, 'message' => 'Unauthorized');
        }
        
        $wpdb->update(
            $this->applicants_table,
            array('status' => 'declined'),
            array('id' => $applicant_id)
        );
        
        ti_log_activity('Applicant declined', array('applicant_id' => $applicant_id));
        
        return array('success' => true, 'message' => 'Applicant declined');
    }
    
    /**
     * Select Final Tenant
     */
    public function select_tenant($applicant_id, $landlord_id) {
        global $wpdb;
        
        // Verify ownership
        $applicant = $wpdb->get_row($wpdb->prepare(
            "SELECT a.*, p.landlord_id 
            FROM {$this->applicants_table} a
            INNER JOIN {$wpdb->prefix}ti_properties p ON a.property_id = p.id
            WHERE a.id = %d",
            $applicant_id
        ));
        
        if (!$applicant || $applicant->landlord_id != $landlord_id) {
            return array('success' => false, 'message' => 'Unauthorized');
        }
        
        // Mark as selected
        $wpdb->update(
            $this->applicants_table,
            array('is_selected' => 1, 'status' => 'approved'),
            array('id' => $applicant_id)
        );
        
        // Update property status
        $wpdb->update(
            $wpdb->prefix . 'ti_properties',
            array('status' => 'tenant_active'),
            array('id' => $applicant->property_id)
        );
        
        ti_log_activity('Tenant selected', array('applicant_id' => $applicant_id));
        
        return array('success' => true, 'message' => 'Tenant selected successfully');
    }
}

// AJAX Handlers
function ti_ajax_invite_applicant() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $handler = new TI_Assessment_Handler();
    $result = $handler->invite_applicant($_POST);
    
    wp_send_json($result);
}
add_action('wp_ajax_ti_invite_applicant', 'ti_ajax_invite_applicant');

// AJAX: Send a preview/test SMS to the provided number (does not create applicant)
function ti_ajax_send_preview_sms() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();

    $phone = sanitize_text_field($_POST['mobile_number'] ?? '');
    $name = sanitize_text_field($_POST['full_name'] ?? '');
    $property_id = intval($_POST['property_id'] ?? 0);

    $digits_len = strlen(preg_replace('/[^0-9]/', '', $phone));
    if (empty($phone) || $digits_len < 7) {
        wp_send_json_error(array('message' => 'Please provide a valid mobile number.'));
    }

    if (empty($name)) {
        wp_send_json_error(array('message' => 'Please provide the applicant name.'));
    }

    if (empty($property_id)) {
        wp_send_json_error(array('message' => 'Please select a property.'));
    }

    global $wpdb;
    $property = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ti_properties WHERE id = %d",
        $property_id
    ));

    if (!$property) {
        wp_send_json_error(array('message' => 'Property not found'));
    }

    $phone_digits = preg_replace('/[^0-9]/', '', $phone);
    $link = home_url('/assessment/');
    $message = "Hi {$name}, this is a preview of the Integrity Assessment SMS for {$property->street_address}. Visit: {$link}";

    $notification_handler = new TI_Notification_Handler();
    $send_result = $notification_handler->send_sms(0, $phone, $message, 'preview');

    if (is_wp_error($send_result)) {
        wp_send_json_error(array('message' => $send_result->get_error_message()));
    }

    wp_send_json_success(array('message' => 'Preview SMS sent successfully. Message SID: ' . esc_html($send_result)));
}
add_action('wp_ajax_ti_send_preview_sms', 'ti_ajax_send_preview_sms');

function ti_ajax_submit_assessment() {
    $handler = new TI_Assessment_Handler();
    $result = $handler->submit_assessment($_POST);
    
    wp_send_json($result);
}
add_action('wp_ajax_nopriv_ti_submit_assessment', 'ti_ajax_submit_assessment');

function ti_ajax_approve_applicant() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $applicant_id = intval($_POST['applicant_id'] ?? 0);
    $landlord_id = ti_get_current_landlord_id();
    
    $handler = new TI_Assessment_Handler();
    $result = $handler->approve_applicant($applicant_id, $landlord_id);
    
    wp_send_json($result);
}
add_action('wp_ajax_ti_approve_applicant', 'ti_ajax_approve_applicant');

function ti_ajax_decline_applicant() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $applicant_id = intval($_POST['applicant_id'] ?? 0);
    $landlord_id = ti_get_current_landlord_id();
    
    $handler = new TI_Assessment_Handler();
    $result = $handler->decline_applicant($applicant_id, $landlord_id);
    
    wp_send_json($result);
}
add_action('wp_ajax_ti_decline_applicant', 'ti_ajax_decline_applicant');

function ti_ajax_select_tenant() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $applicant_id = intval($_POST['applicant_id'] ?? 0);
    $landlord_id = ti_get_current_landlord_id();
    
    $handler = new TI_Assessment_Handler();
    $result = $handler->select_tenant($applicant_id, $landlord_id);
    
    wp_send_json($result);
}
add_action('wp_ajax_ti_select_tenant', 'ti_ajax_select_tenant');

// AJAX Handler: Get Assessment Progress
function ti_ajax_get_assessment_progress() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $applicant_id = intval($_POST['applicant_id'] ?? 0);
    
    global $wpdb;
    $assessments = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ti_assessments WHERE applicant_id = %d ORDER BY day_number ASC",
        $applicant_id
    ), ARRAY_A);
    
    $handler = new TI_Assessment_Handler();
    $current_day = $handler->get_current_day($applicant_id);
    
    $days = array();
    foreach ($assessments as $assessment) {
        $days[$assessment['day_number']] = $assessment;
    }
    
    wp_send_json_success(array(
        'days' => $days,
        'current_day' => $current_day
    ));
}
add_action('wp_ajax_ti_get_assessment_progress', 'ti_ajax_get_assessment_progress');