<?php
/**
 * Tenant Integrity Systems™ - Notification Handler
 * File: tenant-integrity/includes/class-notification-handler.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Notification_Handler {
    
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'ti_notifications';
    }
    
    /**
     * Send Assessment Invitation SMS
     */
    public function send_assessment_invitation($applicant_id, $phone, $name, $property_address, $link) {
        $message = "Hi {$name}, your landlord has invited you to complete a 7-day Integrity Assessment for the property at {$property_address}. ";
        $message .= "This takes only 2-3 minutes per day. Click here to start: {$link}";
        
        return $this->send_sms($applicant_id, $phone, $message, 'applicant');
    }
    
    /**
     * Send Assessment Email
     */
    public function send_assessment_email($email, $name, $property_address, $link) {
        $subject = 'Your 7-Day Integrity Assessment™ - Get Started';
        
        $message = '<h2>🏠 Tenant Integrity Assessment™</h2>';
        $message .= '<p>Hi ' . esc_html($name) . ',</p>';
        $message .= '<p>Your landlord has invited you to complete a 7-day Integrity Assessment for:</p>';
        $message .= '<p style="background: #F8F9FA; padding: 15px; border-radius: 8px; border-left: 4px solid #2E5C8A;">';
        $message .= '<strong>Property:</strong> ' . esc_html($property_address);
        $message .= '</p>';
        $message .= '<h3>What is the Integrity Assessment™?</h3>';
        $message .= '<ul>';
        $message .= '<li>A simple 7-day check-in process</li>';
        $message .= '<li>Takes only 2-3 minutes per day</li>';
        $message .= '<li>Shows how you handle daily tasks</li>';
        $message .= '<li>Helps both you and your landlord feel confident</li>';
        $message .= '</ul>';
        $message .= '<p><a href="' . esc_url($link) . '" style="display: inline-block; padding: 14px 28px; background: #2E5C8A; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; margin: 20px 0;">Start Assessment Now</a></p>';
        $message .= '<p style="color: #666; font-size: 14px;">This link will expire in 8 days.</p>';
        $message .= '<hr style="border: none; border-top: 1px solid #E0E6ED; margin: 30px 0;">';
        $message .= '<p style="color: #999; font-size: 12px;">You received this because your landlord invited you to complete a tenant integrity assessment.</p>';
        
        return ti_send_email($email, $subject, $message);
    }
    
    /**
     * Send Daily Reminder
     */
    public function send_daily_reminder($applicant_id, $phone, $name, $day, $link) {
        $message = "Hi {$name}, reminder to complete your Day {$day} Integrity Assessment (takes 2-3 minutes). Click: {$link}";
        
        return $this->send_sms($applicant_id, $phone, $message, 'applicant');
    }
    
    /**
     * Send Assessment Completed Notification
     */
    public function send_completion_notification($applicant_id, $phone, $name) {
        $message = "Congratulations {$name}! You've completed your 7-day Integrity Assessment. Your landlord will review your application shortly.";
        
        return $this->send_sms($applicant_id, $phone, $message, 'applicant');
    }
    
    /**
     * Notify Landlord of Completion
     */
    public function notify_landlord_completion($landlord_id, $applicant_name, $property_address) {
        $user = get_userdata($landlord_id);
        
        if (!$user) {
            return false;
        }
        
        $subject = 'Integrity Assessment Completed - ' . $applicant_name;
        $dashboard_url = ti_get_dashboard_url('assessments');
        
        $message = '<h2>Assessment Complete! 🎉</h2>';
        $message .= '<p>Hi ' . esc_html($user->display_name) . ',</p>';
        $message .= '<p><strong>' . esc_html($applicant_name) . '</strong> has completed the 7-day Integrity Assessment for:</p>';
        $message .= '<p style="background: #F8F9FA; padding: 15px; border-radius: 8px; border-left: 4px solid #2E5C8A;">';
        $message .= '<strong>Property:</strong> ' . esc_html($property_address);
        $message .= '</p>';
        $message .= '<p>Their complete integrity report is now available for your review.</p>';
        $message .= '<p><a href="' . esc_url($dashboard_url) . '" style="display: inline-block; padding: 14px 28px; background: #2E5C8A; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; margin: 20px 0;">View Report & Decide</a></p>';
        
        return ti_send_email($user->user_email, $subject, $message);
    }
    
    /**
     * Send SMS via Twilio or similar service
     */
    private function send_sms($recipient_id, $phone, $message, $recipient_type = 'applicant') {
        global $wpdb;
        
        // Log notification
        $wpdb->insert($this->table_name, array(
            'recipient_id' => $recipient_id,
            'recipient_type' => $recipient_type,
            'notification_type' => 'sms',
            'message' => $message,
            'status' => 'pending'
        ));
        
        $notification_id = $wpdb->insert_id;
        
        // If a helper function from our Twilio plugin exists, use it
        if (function_exists('twilio_notifier_send_sms')) {
            // Normalize phone to E.164 using theme helper
            $to = ti_format_phone_e164($phone);
            if (!$to) {
                $wpdb->update(
                    $this->table_name,
                    array(
                        'status' => 'failed',
                        'provider_response' => 'Invalid phone number format'
                    ),
                    array('id' => $notification_id)
                );
                return new WP_Error('invalid_phone', 'Invalid phone number format');
            }

            $result = twilio_notifier_send_sms($to, $message);

            if (is_wp_error($result)) {
                $wpdb->update(
                    $this->table_name,
                    array(
                        'status' => 'failed',
                        'provider_response' => $result->get_error_message()
                    ),
                    array('id' => $notification_id)
                );

                return $result;
            }

            // $result should be a message SID string
            $wpdb->update(
                $this->table_name,
                array(
                    'status' => 'sent',
                    'sent_at' => current_time('mysql'),
                    'provider_response' => (string) $result
                ),
                array('id' => $notification_id)
            );

            return (string) $result;
        }

        // Get Twilio credentials from options for the older in-theme method
        $twilio_sid = get_option('ti_twilio_account_sid', '');
        $twilio_token = get_option('ti_twilio_auth_token', '');
        $twilio_from = get_option('ti_twilio_from_number', '');

        // If no Twilio configured, just log and return success (for development)
        if (empty($twilio_sid) || empty($twilio_token) || empty($twilio_from)) {
            ti_log_activity('SMS would be sent (no Twilio configured)', array(
                'phone' => $phone,
                'message' => $message
            ));
            
            $wpdb->update(
                $this->table_name,
                array('status' => 'sent', 'sent_at' => current_time('mysql')),
                array('id' => $notification_id)
            );
            
            return true;
        }
        
        // Send via Twilio
        try {
            $url = "https://api.twilio.com/2010-04-01/Accounts/{$twilio_sid}/Messages.json";
            $to_e164 = ti_format_phone_e164($phone);
            if (!$to_e164) {
                $wpdb->update(
                    $this->table_name,
                    array('status' => 'failed', 'provider_response' => 'Invalid phone number format'),
                    array('id' => $notification_id)
                );

                return new WP_Error('invalid_phone', 'Invalid phone number format');
            }
            
            $response = wp_remote_post($url, array(
                'headers' => array(
                    'Authorization' => 'Basic ' . base64_encode("{$twilio_sid}:{$twilio_token}")
                ),
                'body' => array(
                    'From' => $twilio_from,
                    'To' => $to_e164,
                    'Body' => $message
                )
            ));
            
            if (is_wp_error($response)) {
                $wpdb->update(
                    $this->table_name,
                    array(
                        'status' => 'failed',
                        'provider_response' => $response->get_error_message()
                    ),
                    array('id' => $notification_id)
                );
                
                return new WP_Error('http_error', $response->get_error_message());
            }
            
            $wpdb->update(
                $this->table_name,
                array(
                    'status' => 'sent',
                    'sent_at' => current_time('mysql'),
                    'provider_response' => wp_remote_retrieve_body($response)
                ),
                array('id' => $notification_id)
            );
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            if (is_array($data) && isset($data['sid'])) {
                return $data['sid'];
            }

            if (is_array($data) && isset($data['message'])) {
                return new WP_Error('twilio_error', $data['message']);
            }

            return new WP_Error('twilio_error', 'Unknown Twilio response');
            
        } catch (Exception $e) {
            $wpdb->update(
                $this->table_name,
                array(
                    'status' => 'failed',
                    'provider_response' => $e->getMessage()
                ),
                array('id' => $notification_id)
            );
            
            return false;
        }
    }
    
    /**
     * Send Daily Reminders (Cron Job)
     */
    public static function send_daily_reminders() {
        global $wpdb;
        
        $handler = new self();
        
        // Get all applicants with in_progress status
        $applicants = $wpdb->get_results("
            SELECT * FROM {$wpdb->prefix}ti_applicants 
            WHERE status = 'in_progress' 
            AND assessment_start_date IS NOT NULL
        ");
        
        foreach ($applicants as $applicant) {
            // Check if already completed today
            $assessment_handler = new TI_Assessment_Handler();
            $current_day = $assessment_handler->get_current_day($applicant->id);
            
            if ($current_day <= 7) {
                $assessment = $wpdb->get_row($wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}ti_assessments 
                    WHERE applicant_id = %d AND day_number = %d",
                    $applicant->id,
                    $current_day
                ));
                
                // If not completed, send reminder
                if ($assessment && !$assessment->is_completed) {
                    $link = home_url('/assessment/?token=' . $applicant->unique_link_token);
                    $handler->send_daily_reminder(
                        $applicant->id,
                        $applicant->mobile_number,
                        $applicant->full_name,
                        $current_day,
                        $link
                    );
                }
            }
        }
        
        ti_log_activity('Daily reminders sent');
    }
    
    /**
     * Get Notification History
     */
    public function get_notification_history($recipient_id, $limit = 20) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$this->table_name} 
            WHERE recipient_id = %d 
            ORDER BY created_at DESC 
            LIMIT %d",
            $recipient_id,
            $limit
        ));
    }
}