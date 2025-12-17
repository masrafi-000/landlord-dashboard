<?php
/**
 * Recommended way to include parent theme styles.
 * (Please see http://codex.wordpress.org/Child_Themes#How_to_Create_a_Child_Theme)
 *
 */  

add_action( 'wp_enqueue_scripts', 'astra_child_style' );
				function astra_child_style() {
					wp_enqueue_style( 'parent-style', get_template_directory_uri() . '/style.css' );
					wp_enqueue_style( 'child-style', get_template_directory_uri() . '/style.css', array('parent-style') );
				}

/**
 * Your code goes below.
 */

/**
 * Tenant Integrity Systems™ - Main Functions Integration
 * Add this to your theme's functions.php
 */

// Define constants
define('TI_VERSION', '1.0.0');
define('TI_PATH', get_stylesheet_directory() . '/tenant-integrity/');
define('TI_URL', get_stylesheet_directory_uri() . '/tenant-integrity/');

// Activation Hook
register_activation_hook(__FILE__, 'ti_activate_plugin');
function ti_activate_plugin() {
    require_once TI_PATH . 'includes/activation.php';
    TI_Database_Setup::activate();
}

// Deactivation Hook
register_deactivation_hook(__FILE__, 'ti_deactivate_plugin');
function ti_deactivate_plugin() {
    require_once TI_PATH . 'includes/activation.php';
    TI_Database_Setup::deactivate();
}

// Load Core Files
function ti_load_core_files() {
    // Helper functions
    require_once TI_PATH . 'includes/helper-functions.php';
    
    // Core Classes
    require_once TI_PATH . 'includes/class-auth-handler.php';
    require_once TI_PATH . 'includes/class-property-manager.php';
    require_once TI_PATH . 'includes/class-membership-manager.php';
    require_once TI_PATH . 'includes/class-stripe-integration.php';
    require_once TI_PATH . 'includes/class-assessment-handler.php';
    require_once TI_PATH . 'includes/class-notification-handler.php';
    require_once TI_PATH . 'includes/class-report-generator.php';
    
    // Admin files
    if (is_admin()) {
        require_once TI_PATH . 'admin/admin-settings.php';
        require_once TI_PATH . 'admin/stripe-config.php';
    }
}
add_action('after_setup_theme', 'ti_load_core_files');

// Enqueue Dashboard Styles & Scripts
function ti_enqueue_dashboard_assets() {
    if (is_page_template('page-templates/template-landlord-dashboard.php') || 
        (is_user_logged_in() && current_user_can('landlord'))) {
        
        // Styles
        wp_enqueue_style('ti-dashboard-css', TI_URL . 'assets/css/dashboard-styles.css', array(), TI_VERSION);
        
        // Scripts
        wp_enqueue_script('ti-dashboard-js', TI_URL . 'assets/js/dashboard-main.js', array('jquery'), TI_VERSION, true);
        
        // Stripe JS (only on billing/payment pages)
        if (isset($_GET['page']) && $_GET['page'] === 'billing') {
            wp_enqueue_script('stripe-js', 'https://js.stripe.com/v3/', array(), null, true);
            wp_enqueue_script('ti-stripe-checkout', TI_URL . 'assets/js/stripe-checkout.js', array('jquery', 'stripe-js'), TI_VERSION, true);
        }
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('ti-dashboard-js', 'tiAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ti_ajax_nonce'),
            'stripeKey' => get_option('ti_stripe_publishable_key', '')
        ));
    }
}
add_action('wp_enqueue_scripts', 'ti_enqueue_dashboard_assets');

// Register Dashboard Page Template
function ti_register_page_templates($templates) {
    $templates['page-templates/template-landlord-dashboard.php'] = 'Landlord Dashboard';
    return $templates;
}
add_filter('theme_page_templates', 'ti_register_page_templates');

// Restrict Dashboard Access
function ti_restrict_dashboard_access() {
    if (is_page_template('page-templates/template-landlord-dashboard.php')) {
        if (!is_user_logged_in()) {
            // Send to custom login page and include return URL
            $login_url = home_url('/login');
            $redirect_to = urlencode(get_permalink());
            wp_redirect($login_url . '?redirect_to=' . $redirect_to);
            exit;
        }
        // Only restrict access for users who are NOT landlord or admin
        if (!current_user_can('landlord') && !current_user_can('administrator')) {
            wp_redirect(home_url());
            exit;
        }
        // If user is landlord or admin, allow access (do not redirect to wp-admin)
    }
}
add_action('template_redirect', 'ti_restrict_dashboard_access');

// AJAX Handlers Registration
function ti_register_ajax_handlers() {
    // Property Actions
    add_action('wp_ajax_ti_add_property', 'ti_ajax_add_property');
    add_action('wp_ajax_ti_update_property', 'ti_ajax_update_property');
    add_action('wp_ajax_ti_delete_property', 'ti_ajax_delete_property');
    add_action('wp_ajax_ti_get_properties', 'ti_ajax_get_properties');
    
    // Applicant Actions
    add_action('wp_ajax_ti_invite_applicant', 'ti_ajax_invite_applicant');
    add_action('wp_ajax_ti_get_applicants', 'ti_ajax_get_applicants');
    add_action('wp_ajax_ti_approve_applicant', 'ti_ajax_approve_applicant');
    add_action('wp_ajax_ti_decline_applicant', 'ti_ajax_decline_applicant');
    add_action('wp_ajax_ti_select_tenant', 'ti_ajax_select_tenant');
    
    // Assessment Actions (No auth required - public link)
    add_action('wp_ajax_nopriv_ti_submit_assessment', 'ti_ajax_submit_assessment');
    add_action('wp_ajax_nopriv_ti_get_assessment', 'ti_ajax_get_assessment');
    
    // Integrity Shield Actions
    add_action('wp_ajax_ti_activate_shield', 'ti_ajax_activate_shield');
    add_action('wp_ajax_ti_get_shield_status', 'ti_ajax_get_shield_status');
    
    // Report Actions
    add_action('wp_ajax_ti_generate_report', 'ti_ajax_generate_report');
    add_action('wp_ajax_ti_view_report', 'ti_ajax_view_report');
    
    // Membership/Billing Actions
    add_action('wp_ajax_ti_check_membership', 'ti_ajax_check_membership');
    add_action('wp_ajax_ti_create_subscription', 'ti_ajax_create_subscription');
    add_action('wp_ajax_ti_add_property_slot', 'ti_ajax_add_property_slot');
    // Checkout (create Stripe checkout session) - allow for logged-in users
    add_action('wp_ajax_ti_create_subscription_checkout', 'ti_ajax_create_subscription_checkout');
    add_action('wp_ajax_nopriv_ti_create_subscription_checkout', 'ti_ajax_create_subscription_checkout');
    add_action('wp_ajax_ti_create_subscription_with_payment', 'ti_ajax_create_subscription_with_payment');
    add_action('wp_ajax_nopriv_ti_create_subscription_with_payment', 'ti_ajax_create_subscription_with_payment');
    add_action('wp_ajax_ti_confirm_subscription', 'ti_ajax_confirm_subscription');
    add_action('wp_ajax_nopriv_ti_confirm_subscription', 'ti_ajax_confirm_subscription');
    
    // Message Templates
    add_action('wp_ajax_ti_get_templates', 'ti_ajax_get_templates');
}
add_action('init', 'ti_register_ajax_handlers');

// Custom User Meta for Landlords
function ti_add_landlord_meta($user_id) {
    add_user_meta($user_id, 'ti_property_count', 0, true);
    add_user_meta($user_id, 'ti_membership_status', 'inactive', true);
    add_user_meta($user_id, 'ti_joined_date', current_time('mysql'), true);
}
add_action('user_register', 'ti_add_landlord_meta');

// Add Landlord Menu to Admin Bar
function ti_admin_bar_menu($wp_admin_bar) {
    if (current_user_can('landlord')) {
        $dashboard_page = get_pages(array(
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-templates/template-landlord-dashboard.php'
        ));
        
        if (!empty($dashboard_page)) {
            $wp_admin_bar->add_menu(array(
                'id' => 'ti-dashboard',
                'title' => '🏠 My Dashboard',
                'href' => get_permalink($dashboard_page[0]->ID),
                'meta' => array('class' => 'ti-dashboard-link')
            ));
        }
    }
}
add_action('admin_bar_menu', 'ti_admin_bar_menu', 100);

// Stripe Webhook Handler
function ti_stripe_webhook_handler() {
    if (isset($_GET['ti_stripe_webhook'])) {
        require_once TI_PATH . 'includes/class-stripe-integration.php';
        TI_Stripe_Integration::handle_webhook();
        exit;
    }
}
add_action('init', 'ti_stripe_webhook_handler');

// Cron Job for Assessment Reminders
function ti_schedule_assessment_reminders() {
    if (!wp_next_scheduled('ti_send_daily_reminders')) {
        wp_schedule_event(time(), 'daily', 'ti_send_daily_reminders');
    }
}
add_action('wp', 'ti_schedule_assessment_reminders');

function ti_send_daily_assessment_reminders() {
    require_once TI_PATH . 'includes/class-notification-handler.php';
    TI_Notification_Handler::send_daily_reminders();
}
add_action('ti_send_daily_reminders', 'ti_send_daily_assessment_reminders');

// Custom Body Classes for Dashboard
function ti_dashboard_body_class($classes) {
    if (is_page_template('page-templates/template-landlord-dashboard.php')) {
        $classes[] = 'ti-dashboard';
        $classes[] = 'ti-sidebar-layout';
    }
    return $classes;
}
add_filter('body_class', 'ti_dashboard_body_class');

// Initialize on first install
function ti_first_install_check() {
    global $wpdb;
    $installed = get_option('ti_installed');
    $properties_table = $wpdb->prefix . 'ti_properties';
    $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $properties_table));

    // If not marked installed OR main table missing, run activation to create tables and role
    if (!$installed || !$table_exists) {
        require_once TI_PATH . 'includes/activation.php';
        TI_Database_Setup::activate();
        update_option('ti_installed', true);
        update_option('ti_install_date', current_time('mysql'));
    }
}
add_action('after_setup_theme', 'ti_first_install_check');



////new handlers can be added below this line

// Activate Shield
function ti_ajax_activate_shield() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $property_id = intval($_POST['property_id'] ?? 0);
    $tenant_id = intval($_POST['tenant_id'] ?? 0);
    $landlord_id = ti_get_current_landlord_id();
    
    global $wpdb;
    $shields_table = $wpdb->prefix . 'ti_integrity_shields';
    $current_month = ti_get_current_month_year();
    
    // Verify property ownership
    $property = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ti_properties WHERE id = %d AND landlord_id = %d",
        $property_id,
        $landlord_id
    ));
    
    if (!$property) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    // Check if shield already exists
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$shields_table} WHERE property_id = %d AND month_year = %s",
        $property_id,
        $current_month
    ));
    
    if ($existing) {
        wp_send_json_error(array('message' => 'Shield already active for this month'));
    }
    
    // Create shield
    $result = $wpdb->insert($shields_table, array(
        'property_id' => $property_id,
        'tenant_id' => $tenant_id,
        'month_year' => $current_month,
        'status' => 'active',
        'started_at' => current_time('mysql')
    ));
    
    if ($result) {
        // Send notification to tenant
        $tenant = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ti_applicants WHERE id = %d",
            $tenant_id
        ));
        
        if ($tenant) {
            $notification_handler = new TI_Notification_Handler();
            // Send SMS/Email about shield activation
        }
        
        wp_send_json_success(array('message' => 'Monthly Integrity Shield activated successfully!'));
    } else {
        wp_send_json_error(array('message' => 'Failed to activate shield'));
    }
}
add_action('wp_ajax_ti_activate_shield', 'ti_ajax_activate_shield');

// Get Shield Details
function ti_ajax_get_shield_details() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $shield_id = intval($_POST['shield_id'] ?? 0);
    
    global $wpdb;
    $shield = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ti_integrity_shields WHERE id = %d",
        $shield_id
    ));
    
    if (!$shield) {
        wp_send_json_error(array('message' => 'Shield not found'));
    }
    
    $html = '<div>';
    $html .= '<p><strong>Status:</strong> ' . ucfirst($shield->status) . '</p>';
    $html .= '<p><strong>Month:</strong> ' . date('F Y', strtotime($shield->month_year . '-01')) . '</p>';
    $html .= '<p><strong>Progress:</strong> ' . $shield->completion_percentage . '%</p>';
    $html .= '<p><strong>Discount Applied:</strong> ' . ti_format_currency($shield->discount_applied) . '</p>';
    $html .= '</div>';
    
    wp_send_json_success(array('html' => $html));
}
add_action('wp_ajax_ti_get_shield_details', 'ti_ajax_get_shield_details');

// ===== BILLING HANDLERS =====

// Cancel Subscription
function ti_ajax_cancel_subscription() {
    ti_verify_ajax_nonce();
    ti_check_landlord_permission();
    
    $landlord_id = ti_get_current_landlord_id();
    $membership_manager = new TI_Membership_Manager();
    
    $result = $membership_manager->cancel_membership($landlord_id);
    
    if ($result) {
        wp_send_json_success(array('message' => 'Subscription canceled successfully'));
    } else {
        wp_send_json_error(array('message' => 'Failed to cancel subscription'));
    }
}
add_action('wp_ajax_ti_cancel_subscription', 'ti_ajax_cancel_subscription');

// ===== ACCOUNT SETTINGS HANDLERS =====

// Update Profile
function ti_ajax_update_profile() {
    ti_verify_ajax_nonce();
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $user_id = get_current_user_id();
    
    $userdata = array(
        'ID' => $user_id,
        'display_name' => sanitize_text_field($_POST['display_name'] ?? ''),
        'user_email' => sanitize_email($_POST['user_email'] ?? '')
    );
    
    $result = wp_update_user($userdata);
    
    if (!is_wp_error($result)) {
        // Update phone
        if (!empty($_POST['phone'])) {
            update_user_meta($user_id, 'ti_phone', sanitize_text_field($_POST['phone']));
        }
        
        wp_send_json_success(array('message' => 'Profile updated successfully'));
    } else {
        wp_send_json_error(array('message' => $result->get_error_message()));
    }
}
add_action('wp_ajax_ti_update_profile', 'ti_ajax_update_profile');

// Change Password
function ti_ajax_change_password() {
    ti_verify_ajax_nonce();
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $user_id = get_current_user_id();
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    
    // Verify current password
    $user = get_userdata($user_id);
    if (!wp_check_password($current_password, $user->user_pass, $user_id)) {
        wp_send_json_error(array('message' => 'Current password is incorrect'));
    }
    
    // Update password
    wp_set_password($new_password, $user_id);
    
    wp_send_json_success(array('message' => 'Password updated successfully'));
}
add_action('wp_ajax_ti_change_password', 'ti_ajax_change_password');

// Update Notifications
function ti_ajax_update_notifications() {
    ti_verify_ajax_nonce();
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $user_id = get_current_user_id();
    
    update_user_meta($user_id, 'ti_email_notifications', isset($_POST['email_notifications']) ? '1' : '0');
    update_user_meta($user_id, 'ti_sms_notifications', isset($_POST['sms_notifications']) ? '1' : '0');
    update_user_meta($user_id, 'ti_weekly_reports', isset($_POST['weekly_reports']) ? '1' : '0');
    
    wp_send_json_success(array('message' => 'Notification preferences updated'));
}
add_action('wp_ajax_ti_update_notifications', 'ti_ajax_update_notifications');

// ===== SUPPORT HANDLERS =====

// Submit Support Ticket
function ti_ajax_submit_support() {
    ti_verify_ajax_nonce();
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array('message' => 'Please login to submit support request'));
    }
    
    $name = sanitize_text_field($_POST['name'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $subject = sanitize_text_field($_POST['subject'] ?? '');
    $message = sanitize_textarea_field($_POST['message'] ?? '');
    
    if (empty($name) || empty($email) || empty($message)) {
        wp_send_json_error(array('message' => 'Please fill in all required fields'));
    }
    
    // Send email to support
    $admin_email = get_option('admin_email');
    $email_subject = 'Support Request: ' . $subject;
    $email_message = "Name: {$name}\n";
    $email_message .= "Email: {$email}\n";
    $email_message .= "Subject: {$subject}\n\n";
    $email_message .= "Message:\n{$message}";
    
    $sent = wp_mail($admin_email, $email_subject, $email_message);
    
    if ($sent) {
        // Send confirmation to user
        $confirmation = "Thank you for contacting support.\n\n";
        $confirmation .= "We've received your message and will respond within 24 hours.\n\n";
        $confirmation .= "Your message:\n{$message}";
        
        wp_mail($email, 'Support Request Received', $confirmation);
        
        wp_send_json_success(array('message' => 'Message sent successfully! We\'ll respond within 24 hours.'));
    } else {
        wp_send_json_error(array('message' => 'Failed to send message. Please try again.'));
    }
}
add_action('wp_ajax_ti_submit_support', 'ti_ajax_submit_support');