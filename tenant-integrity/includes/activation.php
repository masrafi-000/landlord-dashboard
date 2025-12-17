<?php
/**
 * Tenant Integrity Systems™ - Database Activation
 * File: tenant-integrity/includes/activation.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Database_Setup {
    
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Properties Table
        $table_properties = $wpdb->prefix . 'ti_properties';
        $sql_properties = "CREATE TABLE $table_properties (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            landlord_id bigint(20) NOT NULL,
            street_address varchar(255) NOT NULL,
            city varchar(100) NOT NULL,
            state varchar(2) NOT NULL,
            zip_code varchar(10) NOT NULL,
            unit_apt varchar(50) DEFAULT NULL,
            status enum('vacant','in_process','waiting_approval','tenant_active') DEFAULT 'vacant',
            process_day tinyint(2) DEFAULT 0,
            membership_status enum('active','inactive','pending') DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY landlord_id (landlord_id),
            KEY status (status)
        ) $charset_collate;";
        dbDelta($sql_properties);
        
        // Applicants/Tenants Table
        $table_applicants = $wpdb->prefix . 'ti_applicants';
        $sql_applicants = "CREATE TABLE $table_applicants (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            property_id bigint(20) NOT NULL,
            full_name varchar(255) NOT NULL,
            mobile_number varchar(20) NOT NULL,
            email varchar(255) DEFAULT NULL,
            type enum('applicant','existing_tenant') DEFAULT 'applicant',
            status enum('invited','in_progress','completed','approved','declined','blocked') DEFAULT 'invited',
            unique_link_token varchar(64) NOT NULL,
            assessment_start_date datetime DEFAULT NULL,
            assessment_end_date datetime DEFAULT NULL,
            is_selected tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY property_id (property_id),
            KEY unique_link_token (unique_link_token),
            KEY status (status)
        ) $charset_collate;";
        dbDelta($sql_applicants);
        
        // Assessments (7-Day Check-ins) Table
        $table_assessments = $wpdb->prefix . 'ti_assessments';
        $sql_assessments = "CREATE TABLE $table_assessments (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            applicant_id bigint(20) NOT NULL,
            day_number tinyint(1) NOT NULL,
            question_1 text DEFAULT NULL,
            answer_1 text DEFAULT NULL,
            question_2 text DEFAULT NULL,
            answer_2 text DEFAULT NULL,
            question_3 text DEFAULT NULL,
            answer_3 text DEFAULT NULL,
            completed_at datetime DEFAULT NULL,
            is_completed tinyint(1) DEFAULT 0,
            ip_address varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY applicant_id (applicant_id),
            KEY day_number (day_number)
        ) $charset_collate;";
        dbDelta($sql_assessments);
        
        // Monthly Integrity Shields Table
        $table_shields = $wpdb->prefix . 'ti_integrity_shields';
        $sql_shields = "CREATE TABLE $table_shields (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            property_id bigint(20) NOT NULL,
            tenant_id bigint(20) NOT NULL,
            month_year varchar(7) NOT NULL,
            status enum('active','completed','incomplete','pending') DEFAULT 'pending',
            discount_applied decimal(10,2) DEFAULT 0.00,
            completion_percentage tinyint(3) DEFAULT 0,
            started_at datetime DEFAULT NULL,
            completed_at datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY property_id (property_id),
            KEY tenant_id (tenant_id),
            KEY month_year (month_year)
        ) $charset_collate;";
        dbDelta($sql_shields);
        
        // Memberships Table
        $table_memberships = $wpdb->prefix . 'ti_memberships';
        $sql_memberships = "CREATE TABLE $table_memberships (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            landlord_id bigint(20) NOT NULL,
            property_count int(5) DEFAULT 1,
            stripe_customer_id varchar(255) DEFAULT NULL,
            stripe_subscription_id varchar(255) DEFAULT NULL,
            subscription_status enum('active','canceled','past_due','trialing','paused') DEFAULT 'active',
            plan_type varchar(50) DEFAULT 'basic',
            billing_cycle enum('monthly','yearly') DEFAULT 'monthly',
            next_billing_date datetime DEFAULT NULL,
            total_amount decimal(10,2) DEFAULT 0.00,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY landlord_id (landlord_id),
            KEY stripe_customer_id (stripe_customer_id)
        ) $charset_collate;";
        dbDelta($sql_memberships);
        
        // Reports Table
        $table_reports = $wpdb->prefix . 'ti_reports';
        $sql_reports = "CREATE TABLE $table_reports (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            applicant_id bigint(20) NOT NULL,
            property_id bigint(20) NOT NULL,
            integrity_score int(3) DEFAULT NULL,
            report_data longtext DEFAULT NULL,
            report_type enum('assessment','shield','monthly') DEFAULT 'assessment',
            viewed_by_landlord tinyint(1) DEFAULT 0,
            viewed_at datetime DEFAULT NULL,
            generated_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY applicant_id (applicant_id),
            KEY property_id (property_id)
        ) $charset_collate;";
        dbDelta($sql_reports);
        
        // Notifications Log Table
        $table_notifications = $wpdb->prefix . 'ti_notifications';
        $sql_notifications = "CREATE TABLE $table_notifications (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            recipient_id bigint(20) NOT NULL,
            recipient_type enum('landlord','applicant','tenant') DEFAULT 'applicant',
            notification_type enum('sms','email') DEFAULT 'sms',
            subject varchar(255) DEFAULT NULL,
            message text NOT NULL,
            status enum('sent','failed','pending') DEFAULT 'pending',
            provider_response text DEFAULT NULL,
            sent_at datetime DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY recipient_id (recipient_id),
            KEY status (status)
        ) $charset_collate;";
        dbDelta($sql_notifications);
        
        // Message Templates Table
        $table_templates = $wpdb->prefix . 'ti_message_templates';
        $sql_templates = "CREATE TABLE $table_templates (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            template_name varchar(255) NOT NULL,
            template_type enum('applicant','existing_tenant','general') DEFAULT 'general',
            subject varchar(255) DEFAULT NULL,
            message_body text NOT NULL,
            variables text DEFAULT NULL,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";
        dbDelta($sql_templates);
        
        // Update version
        update_option('ti_db_version', '1.0.0');
        
        // Insert default message templates
        self::insert_default_templates();
        
        return true;
    }
    
    private static function insert_default_templates() {
        global $wpdb;
        $table = $wpdb->prefix . 'ti_message_templates';
        
        $templates = array(
            array(
                'template_name' => 'Applicant - Initial Explanation',
                'template_type' => 'applicant',
                'message_body' => "Thanks for your interest in the property.\nBefore we move forward, I use a short 7-day check-in called the Integrity Assessment™.\nIt's not a background check — it simply shows how someone handles small daily tasks.\nIt's quick (2-3 minutes per day) and helps both of us feel confident moving forward.\nI'll send you the official link shortly.",
                'variables' => 'property_address'
            ),
            array(
                'template_name' => 'Applicant - SMS Link Preparation',
                'template_type' => 'applicant',
                'message_body' => "You'll soon receive a text message with your 7-day Integrity Assessment link.\nJust follow the instructions each day — it's simple and only a few minutes daily.",
                'variables' => 'applicant_name'
            ),
            array(
                'template_name' => 'Existing Tenant - Intro to Shield',
                'template_type' => 'existing_tenant',
                'message_body' => "Hi, starting this month, I'm using a tenant-support system called the Monthly Integrity Shield™.\nIt helps keep communication clear, prevents issues from escalating, and documents everything for both sides.\n\nEach month you'll complete a short 7-day check-in — only 2-3 minutes a day — and when you participate, you automatically qualify for a \$50 rent discount for that month.\n\nI'll activate it soon so you can receive your first link.",
                'variables' => 'tenant_name,property_address'
            ),
            array(
                'template_name' => 'Existing Tenant - Before Activation',
                'template_type' => 'existing_tenant',
                'message_body' => "You'll soon receive your first Monthly Integrity Shield™ link by text.\nIt's a short 7-day check-in — only 2-3 minutes each day.\n\nWhen you complete the check-ins for the month, you automatically qualify for a \$50 rent discount for that month.\n\nThanks for participating — it helps both of us stay aligned and avoid future issues.",
                'variables' => 'tenant_name'
            )
        );
        
        foreach ($templates as $template) {
            $wpdb->insert($table, $template);
        }
    }
    
    public static function create_landlord_role() {
        add_role(
            'landlord',
            'Landlord',
            array(
                'read' => true,
                'manage_ti_properties' => true,
                'invite_ti_applicants' => true,
                'view_ti_reports' => true,
                'manage_ti_shields' => true,
                'edit_ti_properties' => true,
                'delete_ti_properties' => true
            )
        );
    }
    
    public static function activate() {
        self::create_tables();
        self::create_landlord_role();
        flush_rewrite_rules();
    }
    
    public static function deactivate() {
        flush_rewrite_rules();
    }
}