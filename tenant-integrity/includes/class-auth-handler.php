<?php
/**
 * Tenant Integrity Systems™ - Authentication Handler
 * File: tenant-integrity/includes/class-auth-handler.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Auth_Handler {
    
    /**
     * Register New User
     */
    public static function register_user($data) {
        // Validate nonce
        if (!isset($data['nonce']) || !wp_verify_nonce($data['nonce'], 'ti_register_nonce')) {
            return array(
                'success' => false,
                'message' => 'Security check failed'
            );
        }
        
        // Validate required fields
        $required_fields = array('full_name', 'email', 'phone', 'password', 'confirm_password');
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return array(
                    'success' => false,
                    'message' => 'Please fill in all required fields'
                );
            }
        }
        
        // Validate email
        $email = sanitize_email($data['email']);
        if (!is_email($email)) {
            return array(
                'success' => false,
                'message' => 'Please enter a valid email address'
            );
        }
        
        // Check if email exists
        if (email_exists($email)) {
            return array(
                'success' => false,
                'message' => 'This email is already registered. Please login instead.'
            );
        }
        
        // Validate password
        if (strlen($data['password']) < 8) {
            return array(
                'success' => false,
                'message' => 'Password must be at least 8 characters long'
            );
        }
        
        if ($data['password'] !== $data['confirm_password']) {
            return array(
                'success' => false,
                'message' => 'Passwords do not match'
            );
        }
        
        // Validate phone
        $phone = sanitize_text_field($data['phone']);
        if (!ti_validate_phone_number($phone)) {
            return array(
                'success' => false,
                'message' => 'Please enter a valid phone number'
            );
        }
        
        // Check terms agreement
        if (empty($data['terms'])) {
            return array(
                'success' => false,
                'message' => 'You must agree to the Terms of Service'
            );
        }
        
        // Create username from email
        $username = sanitize_user(strtolower(explode('@', $email)[0]));
        
        // Make username unique if exists
        if (username_exists($username)) {
            $username = $username . '_' . rand(100, 999);
        }
        
        // Prepare user data - new users register as subscribers (free users)
        $user_data = array(
            'user_login' => $username,
            'user_email' => $email,
            'user_pass'  => $data['password'],
            'display_name' => sanitize_text_field($data['full_name']),
            'first_name' => sanitize_text_field(explode(' ', $data['full_name'])[0]),
            'role' => 'subscriber'
        );
        
        // Create user
        $user_id = wp_insert_user($user_data);
        
        if (is_wp_error($user_id)) {
            return array(
                'success' => false,
                'message' => 'Registration failed: ' . $user_id->get_error_message()
            );
        }
        
        // Add user meta
        update_user_meta($user_id, 'ti_phone', $phone);
        update_user_meta($user_id, 'ti_property_count', 0);
        // New users are free subscribers until they purchase
        update_user_meta($user_id, 'ti_membership_status', 'inactive');
        update_user_meta($user_id, 'ti_registration_date', current_time('mysql'));
        update_user_meta($user_id, 'ti_subscription_required', false);
        
        // Log the user in (but don't give full access yet)
        wp_set_current_user($user_id);
        wp_set_auth_cookie($user_id, true);
        
        ti_log_activity('User registered (free subscriber)', array('user_id' => $user_id, 'email' => $email));

        // After registration, send user to the dashboard (free subscriber)
        return array(
            'success' => true,
            'message' => 'Account created successfully! Redirecting to dashboard...',
            'redirect_url' => ti_get_dashboard_url(),
            'user_id' => $user_id
        );
    }
    
    /**
     * Login User
     */
    public static function login_user($data) {
        // Validate nonce
        if (!isset($data['nonce']) || !wp_verify_nonce($data['nonce'], 'ti_login_nonce')) {
            return array(
                'success' => false,
                'message' => 'Security check failed'
            );
        }
        
        // Validate required fields
        if (empty($data['username']) || empty($data['password'])) {
            return array(
                'success' => false,
                'message' => 'Please enter your email and password'
            );
        }
        
        // Prepare credentials
        $credentials = array(
            'user_login'    => sanitize_text_field($data['username']),
            'user_password' => $data['password'],
            'remember'      => !empty($data['remember'])
        );
        
        // Attempt login
        $user = wp_signon($credentials, false);
        
        if (is_wp_error($user)) {
            return array(
                'success' => false,
                'message' => 'Invalid email or password'
            );
        }
        
        // Allow subscribers, landlords and administrators to sign in to dashboard
        if (!in_array('landlord', $user->roles) && !in_array('subscriber', $user->roles) && !in_array('administrator', $user->roles)) {
            wp_logout();
            return array(
                'success' => false,
                'message' => 'You do not have permission to access the dashboard'
            );
        }
        
        // Check subscription status
        $membership_status = get_user_meta($user->ID, 'ti_membership_status', true);
        
        if ($membership_status === 'pending_payment') {
            // User registered but didn't complete payment
            $stripe_integration = new TI_Stripe_Integration();
            $checkout_url = $stripe_integration->create_checkout_session($user->ID);

            return array(
                'success' => true,
                'message' => 'Please complete your subscription to access paid features',
                'redirect_url' => $checkout_url
            );
        }

        // Check if subscription is active only for paid landlords.
        $membership_manager = new TI_Membership_Manager();
        $membership = $membership_manager->get_membership($user->ID);

        // If user is a landlord with a membership that is not active, send to billing
        if (in_array('landlord', $user->roles) && $membership && !in_array($membership->subscription_status, array('active', 'trialing'))) {
            return array(
                'success' => true,
                'message' => 'Your subscription is inactive. Redirecting to billing...',
                'redirect_url' => ti_get_dashboard_url('billing') . '&status=inactive'
            );
        }
        
        ti_log_activity('User logged in', array('user_id' => $user->ID));
        
        // Successful login
        return array(
            'success' => true,
            'message' => 'Login successful! Redirecting to dashboard...',
            'redirect_url' => ti_get_dashboard_url()
        );
    }
    
    /**
     * Check if User Can Access Dashboard
     */
    public static function can_access_dashboard($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return false;
        }
        
        $user = get_userdata($user_id);
        
        // Check role
        // Allow landlords, subscribers and administrators
        if (!in_array('landlord', $user->roles) && !in_array('subscriber', $user->roles) && !in_array('administrator', $user->roles)) {
            return false;
        }
        
        // Admin always has access
        if (in_array('administrator', $user->roles)) {
            return true;
        }
        
        // Check membership status
        $membership_status = get_user_meta($user_id, 'ti_membership_status', true);
        if ($membership_status === 'pending_payment') {
            return false;
        }

        // If user is a landlord, ensure they have an active subscription
        if (in_array('landlord', $user->roles)) {
            $membership_manager = new TI_Membership_Manager();
            $membership = $membership_manager->get_membership($user_id);
            if (!$membership || !in_array($membership->subscription_status, array('active', 'trialing'))) {
                return false;
            }
        }

        // Subscribers (free users) may access the dashboard for free features
        return true;
    }
    
    /**
     * Logout User
     */
    public static function logout_user() {
        wp_logout();
        wp_redirect(ti_get_login_url() . '?logged_out=true');
        exit;
    }
}

// AJAX Handler: Register User
function ti_ajax_register_user() {
    $result = TI_Auth_Handler::register_user($_POST);
    
    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result);
    }
}
add_action('wp_ajax_nopriv_ti_register_user', 'ti_ajax_register_user');

// AJAX Handler: Login User
function ti_ajax_login_user() {
    $result = TI_Auth_Handler::login_user($_POST);
    
    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result);
    }
}
add_action('wp_ajax_nopriv_ti_login_user', 'ti_ajax_login_user');

// Restrict Dashboard Access (Enhanced)
function ti_enhanced_dashboard_access_check() {
    if (is_page_template('page-templates/template-landlord-dashboard.php')) {
        if (!is_user_logged_in()) {
            wp_redirect(home_url('/login'));
            exit;
        }
        $user_id = get_current_user_id();
        // Only restrict access for users who are NOT landlord or admin
        if (!TI_Auth_Handler::can_access_dashboard($user_id)) {
            wp_redirect(home_url());
            exit;
        }
        // If user is landlord or admin, allow access (do not redirect to wp-admin)
    }
}
add_action('template_redirect', 'ti_enhanced_dashboard_access_check', 5);