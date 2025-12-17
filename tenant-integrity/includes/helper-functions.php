<?php

/**
 * Tenant Integrity Systems™ - Stripe Integration
 * File: tenant-integrity/includes/class-stripe-integration.php
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get current landlord ID if user is logged in and has landlord access.
 * Returns user ID (int) or false if not available.
 */
if (!function_exists('ti_get_current_landlord_id')) {
    function ti_get_current_landlord_id()
    {
        if (!is_user_logged_in()) {
            return false;
        }

        $user = wp_get_current_user();

        // Allow administrators, landlords and subscribers (free users) to be treated as 'landlord' for dashboard actions
        if (in_array('landlord', (array) $user->roles) || in_array('subscriber', (array) $user->roles) || current_user_can('administrator')) {
            return $user->ID;
        }

        return false;
    }
}

if (!function_exists('ti_get_stripe_price_id')) {
    /**
     * Return configured Stripe Price ID for a given plan type.
     * Options expected: 'ti_stripe_price_basic', 'ti_stripe_price_pro', 'ti_stripe_price_enterprise'
     */
    function ti_get_stripe_price_id($plan_type = 'pro')
    {
        $map = array(
            'basic' => get_option('ti_stripe_price_basic', ''),
            'pro' => get_option('ti_stripe_price_pro', ''),
            'enterprise' => get_option('ti_stripe_price_enterprise', '')
        );

        if (isset($map[$plan_type]) && !empty($map[$plan_type])) {
            return $map[$plan_type];
        }

        // fallback: return pro if available
        return $map['pro'];
    }
}

if (!function_exists('ti_get_dashboard_url')) {
    /**
     * Return the URL to the landlord dashboard page. If a $page slug is provided,
     * it will be appended as the `ti_page` query arg used by the dashboard router.
     */
    function ti_get_dashboard_url($page = '')
    {
        $pages = get_pages(array(
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-templates/template-landlord-dashboard.php'
        ));

        if (!empty($pages) && isset($pages[0]->ID)) {
            $url = get_permalink($pages[0]->ID);
        } else {
            $url = home_url('/');
        }

        if (!empty($page)) {
            $url = add_query_arg('ti_page', $page, $url);
        }

        return $url;
    }
}
// The Stripe integration class lives in `includes/class-stripe-integration.php`.
// We removed the duplicate copy from this helper file to avoid class redeclaration errors.

// Basic utility helpers used across the tenant integrity templates
if (!function_exists('ti_log_activity')) {
    function ti_log_activity($message, $context = array())
    {
        $entry = '[' . date('Y-m-d H:i:s') . '] TI: ' . $message;
        if (!empty($context)) {
            $entry .= ' | ' . json_encode($context);
        }
        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            error_log($entry);
        } else {
            error_log($entry);
        }
    }
}

if (!function_exists('ti_format_currency')) {
    function ti_format_currency($amount)
    {
        return '$' . number_format(floatval($amount), 2);
    }
}

if (!function_exists('ti_send_email')) {
    function ti_send_email($to, $subject, $message, $headers = array())
    {
        $default_headers = array('Content-Type: text/html; charset=UTF-8');
        $headers = array_merge($default_headers, (array) $headers);
        return wp_mail($to, $subject, $message, $headers);
    }
}

if (!function_exists('ti_get_landlord_property_count')) {
    function ti_get_landlord_property_count($landlord_id)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ti_properties';
        // If the table exists, query it; otherwise fall back to user meta
        $exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table));
        if ($exists) {
            return intval($wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE landlord_id = %d", $landlord_id)));
        }
        return intval(get_user_meta($landlord_id, 'ti_property_count', true) ?: 0);
    }
}

if (!function_exists('ti_get_status_badge')) {
    function ti_get_status_badge($status)
    {
        $badges = array(
            'vacant' => '<span class="ti-badge ti-badge-secondary">Vacant</span>',
            'in_process' => '<span class="ti-badge ti-badge-warning">In Process</span>',
            'tenant_active' => '<span class="ti-badge ti-badge-success">Active Tenant</span>',
            'approved' => '<span class="ti-badge ti-badge-success">Approved</span>',
            'waiting_approval' => '<span class="ti-badge ti-badge-info">Waiting Approval</span>',
            'in_progress' => '<span class="ti-badge ti-badge-info">In Progress</span>',
            'completed' => '<span class="ti-badge ti-badge-success">Completed</span>',
        );

        return isset($badges[$status]) ? $badges[$status] : '<span class="ti-badge">' . esc_html($status) . '</span>';
    }
}

if (!function_exists('ti_get_login_url')) {
    /**
     * Return the URL to the custom login page (page using template-login.php) if available.
     * Falls back to `home_url('/login')` if no page is found, and finally to `wp_login_url()`.
     */
    function ti_get_login_url()
    {
        $pages = get_pages(array(
            'meta_key' => '_wp_page_template',
            'meta_value' => 'page-templates/template-login.php'
        ));

        if (!empty($pages) && isset($pages[0]->ID)) {
            return get_permalink($pages[0]->ID);
        }

        // Prefer a front-end /login path if present (may be rewritten by site)
        $custom = home_url('/login');
        // If that resolves to the site's root (no rewrite), fallback to wp_login_url
        if (untrailingslashit($custom) !== untrailingslashit(home_url('/'))) {
            return $custom;
        }

        return wp_login_url();
    }
}

// US State options helper
if (!function_exists('ti_get_state_options')) {
    function ti_get_state_options()
    {
        return array(
            'AL' => 'Alabama',
            'AK' => 'Alaska',
            'AZ' => 'Arizona',
            'AR' => 'Arkansas',
            'CA' => 'California',
            'CO' => 'Colorado',
            'CT' => 'Connecticut',
            'DE' => 'Delaware',
            'FL' => 'Florida',
            'GA' => 'Georgia',
            'HI' => 'Hawaii',
            'ID' => 'Idaho',
            'IL' => 'Illinois',
            'IN' => 'Indiana',
            'IA' => 'Iowa',
            'KS' => 'Kansas',
            'KY' => 'Kentucky',
            'LA' => 'Louisiana',
            'ME' => 'Maine',
            'MD' => 'Maryland',
            'MA' => 'Massachusetts',
            'MI' => 'Michigan',
            'MN' => 'Minnesota',
            'MS' => 'Mississippi',
            'MO' => 'Missouri',
            'MT' => 'Montana',
            'NE' => 'Nebraska',
            'NV' => 'Nevada',
            'NH' => 'New Hampshire',
            'NJ' => 'New Jersey',
            'NM' => 'New Mexico',
            'NY' => 'New York',
            'NC' => 'North Carolina',
            'ND' => 'North Dakota',
            'OH' => 'Ohio',
            'OK' => 'Oklahoma',
            'OR' => 'Oregon',
            'PA' => 'Pennsylvania',
            'RI' => 'Rhode Island',
            'SC' => 'South Carolina',
            'SD' => 'South Dakota',
            'TN' => 'Tennessee',
            'TX' => 'Texas',
            'UT' => 'Utah',
            'VT' => 'Vermont',
            'VA' => 'Virginia',
            'WA' => 'Washington',
            'WV' => 'West Virginia',
            'WI' => 'Wisconsin',
            'WY' => 'Wyoming',
            'DC' => 'District of Columbia'
        );
    }
}

// Simple phone validation helper
if (!function_exists('ti_validate_phone_number')) {
    /**
     * Validate a phone number loosely.
     * Accepts digits, spaces, +, -, parentheses. Returns true if there are
     * at least 7 digits (basic sanity check).
     */
    function ti_validate_phone_number($phone)
    {
        if (empty($phone)) {
            return false;
        }

        // Remove non-digit characters
        $digits = preg_replace('/\D+/', '', $phone);

        // Basic length check (7 digits minimal)
        if (strlen($digits) < 7) {
            return false;
        }

        return true;
    }
}

// Generate a cryptographically-random unique token for applicant links
if (!function_exists('ti_generate_unique_token')) {
    function ti_generate_unique_token($length = 40)
    {
        global $wpdb;
        $table = $wpdb->prefix . 'ti_applicants';

        // create a token and ensure it's not already in use
        do {
            if (function_exists('random_bytes')) {
                $token = bin2hex(random_bytes((int) ceil($length / 2)));
                $token = substr($token, 0, $length);
            } else {
                // fallback: use WP helper
                $token = wp_generate_password($length, false, false);
            }

            $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE unique_link_token = %s", $token));
        } while ($exists);

        return $token;
    }
}

// Verify AJAX nonce sent as 'nonce' in POST/GET. Sends JSON error and exits on failure.
if (!function_exists('ti_verify_ajax_nonce')) {
    function ti_verify_ajax_nonce()
    {
        $nonce = isset($_REQUEST['nonce']) ? wp_unslash($_REQUEST['nonce']) : '';
        if (empty($nonce) || !wp_verify_nonce($nonce, 'ti_ajax_nonce')) {
            if (defined('DOING_AJAX') && DOING_AJAX) {
                wp_send_json_error(array('message' => 'Security check failed'), 403);
            }
            wp_die('Security check failed');
        }
        return true;
    }
}

// Calculate number of days passed since assessment start date
if (!function_exists('ti_calculate_assessment_days')) {
    function ti_calculate_assessment_days($start_date)
    {
        if (empty($start_date)) {
            return 0;
        }

        $start_ts = strtotime($start_date);
        if ($start_ts === false) {
            return 0;
        }

        // Use WordPress current_time to respect site timezone
        $now = current_time('timestamp');
        $diff = max(0, $now - $start_ts);

        return (int) floor($diff / DAY_IN_SECONDS);
    }
}

// Ensure current request belongs to an authenticated landlord user. Sends JSON error and exits on failure.
if (!function_exists('ti_check_landlord_permission')) {
    function ti_check_landlord_permission()
    {
        if (!is_user_logged_in() || !ti_get_current_landlord_id()) {
            if (defined('DOING_AJAX') && DOING_AJAX) {
                wp_send_json_error(array('message' => 'Please login to continue'), 403);
            }
            wp_redirect(ti_get_login_url());
            exit;
        }
        return true;
    }
}

// Return current month-year string used by TI (format: YYYY-MM)
if (!function_exists('ti_get_current_month_year')) {
    function ti_get_current_month_year()
    {
        return date('Y-m');
    }
}

// Format a phone number into E.164 style (returns + and digits) where possible
if (!function_exists('ti_format_phone_e164')) {
    /**
     * Attempt to format a phone number string into E.164.
     * - If already begins with '+', strips all non-digits and returns '+' + digits
     * - If digits length == 10, assumes US and returns +1XXXXXXXXXX
     * - If digits length == 11 and first digit == '1', returns +1XXXXXXXXXX
     * - Otherwise returns '+' + digits (best-effort)
     * Returns false if invalid (less than 7 digits)
     */
    function ti_format_phone_e164($phone)
    {
        if (empty($phone)) {
            return false;
        }

        $phone = trim($phone);
        // If starts with +, keep + and remove other non-digits
        if (strpos($phone, '+') === 0) {
            $digits = preg_replace('/\D+/', '', $phone);
            if (strlen($digits) < 7) return false;
            return '+' . $digits;
        }

        // Remove non-digits
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) < 7) return false;

        // US-specific handling
        if (strlen($digits) === 10) {
            return '+1' . $digits;
        }
        if (strlen($digits) === 11 && substr($digits, 0, 1) === '1') {
            return '+' . $digits;
        }

        // Last-resort: prefix plus and return
        return '+' . $digits;
    }
}

// Calculate an integrity score for an applicant across their 7-day assessment
if (!function_exists('ti_calculate_integrity_score')) {
    function ti_calculate_integrity_score($applicant_id)
    {
        global $wpdb;

        if (empty($applicant_id) || !is_numeric($applicant_id)) {
            return null;
        }

        $table = $wpdb->prefix . 'ti_assessments';
        $assessments = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE applicant_id = %d ORDER BY day_number ASC",
            $applicant_id
        ), ARRAY_A);

        if (empty($assessments)) {
            return null;
        }

        // Calculate completed days and average response length
        $completed_days = 0;
        $total_response_length = 0;
        $completion_times = array();
        foreach ($assessments as $a) {

            $day_tasks = 0;

            if (!empty($a['answer_1'])) $day_tasks++;
            if (!empty($a['answer_2'])) $day_tasks++;
            if (!empty($a['answer_3'])) $day_tasks++;


            if (!empty($a['is_completed']) && $day_tasks === 3) {
                $completed_days++;

                $total_response_length +=
                    strlen($a['answer_1']) +
                    strlen($a['answer_2']) +
                    strlen($a['answer_3']);

                // if (!empty($a['completed_at'])) {
                //     $completion_times[] = $a['completed_at'];
                // }
            }
        }

        // Basic completion rate (0-100)
        // $total_days = 7;
        // $completed_days = min($completed_days, $total_days);
        // $completion_rate = round(($completed_days / $total_days) * 100);

        $total_days = 7;
        $completed_days = min($completed_days, $total_days);


        if ($completed_days === 0) {
            return 0;
        }

        // Average response length normalized to a 0-100 scale (assuming 30 chars average per answer is 'good')

        // $avg_response_length = $completed_days > 0 ? round($total_response_length / $completed_days) : 0;
        // $response_score = min(100, round(($avg_response_length / 90) * 100));


         // Progress / completion rate
        $completion_rate = round(($completed_days / $total_days) * 100);

        // Consistency score (day-based growth)
        $consistency_score = round(($completed_days / $total_days) * 100);
        $consistency_score = min(100, max(0, $consistency_score));

        // Response length score (optional quality signal)
        $avg_response_length = round($total_response_length / $completed_days);
        $response_score = min(100, round(($avg_response_length / 90) * 100));

        // Consistency score calculation (use time intervals between completions)

        // if ($completed_days === 0) {
        //     $consistency_score = 0;
        // } elseif (count($completion_times) >= 2) {
        //     $consistency_score = 100;
        // } else {
        //     $intervals = array();
        //     for ($i = 1; $i < count($completion_times); $i++) {
        //         $t1 = strtotime($completion_times[$i - 1]);
        //         $t2 = strtotime($completion_times[$i]);
        //         $hours = abs($t2 - $t1) / 3600;
        //         $intervals[] = $hours;
        //     }
        //     $deviations = array_map(function ($iv) {
        //         return abs($iv - 24);
        //     }, $intervals);
        //     $avg_deviation = array_sum($deviations) / count($deviations);
        //     $consistency_score = max(0, round(100 - ($avg_deviation * 2)));
        // }

          // Final integrity score
        $score = round(
            ($completion_rate * 0.6) +
            ($consistency_score * 0.3) +
            ($response_score * 0.1)
        );

        // Weighted score: 60% completion_rate, 30% consistency, 10% response length
        // $score = round(($completion_rate * 0.6) + ($consistency_score * 0.3) + ($response_score * 0.1));
        // $score = max(0, min(100, $score));

        return max(0, min(100, $score));
    }
}

// Friendly phone formatting for display
if (!function_exists('ti_format_phone_number')) {
    function ti_format_phone_number($phone)
    {
        if (empty($phone)) return '';
        $original = $phone;
        // If already E.164 with +, return sanitized with +
        if (strpos($phone, '+') === 0) {
            $digits = preg_replace('/\D+/', '', $phone);
            return '+' . $digits;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) === 11 && substr($digits, 0, 1) === '1') {
            $area = substr($digits, 1, 3);
            $prefix = substr($digits, 4, 3);
            $line = substr($digits, 7, 4);
            return "+1 ({$area}) {$prefix}-{$line}";
        }
        if (strlen($digits) === 10) {
            $area = substr($digits, 0, 3);
            $prefix = substr($digits, 3, 3);
            $line = substr($digits, 6, 4);
            return "({$area}) {$prefix}-{$line}";
        }
        // Fallback to raw digits or original
        if (!empty($digits)) {
            return $digits;
        }
        return $original;
    }
}

if (!function_exists('ti_get_applicant_status_badge')) {
    function ti_get_applicant_status_badge($status)
    {
        $badges = array(
            'invited' => '<span class="ti-badge ti-badge-secondary">Invited</span>',
            'in_progress' => '<span class="ti-badge ti-badge-warning">In Progress</span>',
            'completed' => '<span class="ti-badge ti-badge-info">Awaiting Review</span>',
            'approved' => '<span class="ti-badge ti-badge-success">Approved</span>',
            'declined' => '<span class="ti-badge ti-badge-danger">Declined</span>',
            'blocked' => '<span class="ti-badge ti-badge-danger">Blocked</span>'
        );
        return isset($badges[$status]) ? $badges[$status] : '<span class="ti-badge">' . esc_html($status) . '</span>';
    }
}
