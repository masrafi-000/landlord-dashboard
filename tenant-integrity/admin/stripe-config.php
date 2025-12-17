<?php
/**
 * Tenant Integrity Systems™ - Stripe Configuration (Admin)
 * File: tenant-integrity/admin/stripe-config.php
 */

if (!defined('ABSPATH')) {
    exit;
}

// Add admin menu
add_action('admin_menu', 'ti_add_stripe_admin_menu');

function ti_add_stripe_admin_menu() {
    add_menu_page(
        'Tenant Integrity Settings',
        'TI Settings',
        'manage_options',
        'ti-settings',
        'ti_render_settings_page',
        'dashicons-admin-home',
        30
    );
    
    add_submenu_page(
        'ti-settings',
        'Stripe Configuration',
        'Stripe Settings',
        'manage_options',
        'ti-stripe-config',
        'ti_render_stripe_config_page'
    );
    
    add_submenu_page(
        'ti-settings',
        'Members',
        'Members',
        'manage_options',
        'ti-members',
        'ti_render_members_page'
    );
}

// Main Settings Page
function ti_render_settings_page() {
    ?>
    <div class="wrap">
        <h1>🏠 Tenant Integrity Systems™ - Settings</h1>
        
        <div class="card" style="max-width: 800px; margin-top: 20px;">
            <h2>System Overview</h2>
            
            <?php
            global $wpdb;
            
            // Get statistics
            $total_landlords = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->users} u 
                INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id 
                WHERE um.meta_key = 'wp_capabilities' AND um.meta_value LIKE '%landlord%'");
            
            $total_properties = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ti_properties");
            
            $active_subscriptions = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ti_memberships 
                WHERE subscription_status = 'active'");
            
            $total_assessments = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ti_applicants");
            ?>
            
            <table class="wp-list-table widefat fixed striped">
                <tbody>
                    <tr>
                        <td><strong>Total Landlords</strong></td>
                        <td><?php echo esc_html($total_landlords); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Properties</strong></td>
                        <td><?php echo esc_html($total_properties); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Active Subscriptions</strong></td>
                        <td><?php echo esc_html($active_subscriptions); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Assessments</strong></td>
                        <td><?php echo esc_html($total_assessments); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="card" style="max-width: 800px; margin-top: 20px;">
            <h2>Quick Links</h2>
            <p>
                <a href="<?php echo admin_url('admin.php?page=ti-stripe-config'); ?>" class="button button-primary">
                    Configure Stripe
                </a>
                <a href="<?php echo admin_url('admin.php?page=ti-members'); ?>" class="button">
                    View Members
                </a>
            </p>
        </div>
    </div>
    <?php
}

// Stripe Configuration Page
function ti_render_stripe_config_page() {
    // Save settings
    if (isset($_POST['ti_save_stripe_settings']) && check_admin_referer('ti_stripe_settings')) {
        update_option('ti_stripe_secret_key', sanitize_text_field($_POST['stripe_secret_key']));
        update_option('ti_stripe_publishable_key', sanitize_text_field($_POST['stripe_publishable_key']));
        update_option('ti_stripe_webhook_secret', sanitize_text_field($_POST['stripe_webhook_secret']));
        // Save Stripe Price IDs for plans
        update_option('ti_stripe_price_basic', sanitize_text_field($_POST['stripe_price_basic'] ?? ''));
        update_option('ti_stripe_price_pro', sanitize_text_field($_POST['stripe_price_pro'] ?? ''));
        update_option('ti_stripe_price_enterprise', sanitize_text_field($_POST['stripe_price_enterprise'] ?? ''));
        
        echo '<div class="notice notice-success"><p>Stripe settings saved successfully!</p></div>';
    }
    
    $secret_key = get_option('ti_stripe_secret_key', '');
    $publishable_key = get_option('ti_stripe_publishable_key', '');
    $webhook_secret = get_option('ti_stripe_webhook_secret', '');
    
    $webhook_url = home_url('/?ti_stripe_webhook=1');
    $price_basic = get_option('ti_stripe_price_basic', '');
    $price_pro = get_option('ti_stripe_price_pro', '');
    $price_enterprise = get_option('ti_stripe_price_enterprise', '');
    ?>
    <div class="wrap">
        <h1>💳 Stripe Configuration</h1>
        
        <div class="card" style="max-width: 800px; margin-top: 20px;">
            <form method="post" action="">
                <?php wp_nonce_field('ti_stripe_settings'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="stripe_secret_key">Secret Key</label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="stripe_secret_key" 
                                   name="stripe_secret_key" 
                                   value="<?php echo esc_attr($secret_key); ?>" 
                                   class="regular-text"
                                   placeholder="sk_test_... or sk_live_...">
                            <p class="description">Your Stripe secret key (starts with sk_)</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="stripe_publishable_key">Publishable Key</label>
                        </th>
                        <td>
                            <input type="text" 
                                   id="stripe_publishable_key" 
                                   name="stripe_publishable_key" 
                                   value="<?php echo esc_attr($publishable_key); ?>" 
                                   class="regular-text"
                                   placeholder="pk_test_... or pk_live_...">
                            <p class="description">Your Stripe publishable key (starts with pk_)</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="stripe_webhook_secret">Webhook Secret</label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="stripe_webhook_secret" 
                                   name="stripe_webhook_secret" 
                                   value="<?php echo esc_attr($webhook_secret); ?>" 
                                   class="regular-text"
                                   placeholder="whsec_...">
                            <p class="description">Your Stripe webhook signing secret (optional but recommended)</p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">Webhook URL</th>
                        <td>
                            <code style="background: #f0f0f1; padding: 8px; display: block; margin-bottom: 10px;">
                                <?php echo esc_url($webhook_url); ?>
                            </code>
                            <p class="description">
                                Add this URL to your Stripe webhook settings. 
                                <a href="https://dashboard.stripe.com/webhooks" target="_blank">Configure in Stripe →</a>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="stripe_price_basic">Basic Plan Price ID</label>
                        </th>
                        <td>
                            <input type="text"
                                   id="stripe_price_basic"
                                   name="stripe_price_basic"
                                   value="<?php echo esc_attr($price_basic); ?>"
                                   class="regular-text"
                                   placeholder="price_xxx">
                            <p class="description">Stripe Price ID for the Basic plan (e.g. price_xxx). Required for on-site payments.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="stripe_price_pro">Pro Plan Price ID</label>
                        </th>
                        <td>
                            <input type="text"
                                   id="stripe_price_pro"
                                   name="stripe_price_pro"
                                   value="<?php echo esc_attr($price_pro); ?>"
                                   class="regular-text"
                                   placeholder="price_xxx">
                            <p class="description">Stripe Price ID for the Pro plan (e.g. price_xxx). Required for on-site payments.</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="stripe_price_enterprise">Enterprise Plan Price ID</label>
                        </th>
                        <td>
                            <input type="text"
                                   id="stripe_price_enterprise"
                                   name="stripe_price_enterprise"
                                   value="<?php echo esc_attr($price_enterprise); ?>"
                                   class="regular-text"
                                   placeholder="price_xxx">
                            <p class="description">Stripe Price ID for the Enterprise plan (e.g. price_xxx). Required for on-site payments.</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" name="ti_save_stripe_settings" class="button button-primary">
                        Save Stripe Settings
                    </button>
                </p>
            </form>
        </div>
        
        <div class="card" style="max-width: 800px; margin-top: 20px;">
            <h2>📋 Webhook Events to Subscribe</h2>
            <p>In your Stripe dashboard, subscribe to these events:</p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><code>checkout.session.completed</code></li>
                <li><code>customer.subscription.created</code></li>
                <li><code>customer.subscription.updated</code></li>
                <li><code>customer.subscription.deleted</code></li>
                <li><code>invoice.payment_succeeded</code></li>
                <li><code>invoice.payment_failed</code></li>
            </ul>
        </div>
        
        <div class="card" style="max-width: 800px; margin-top: 20px;">
            <h2>🔧 Test & Manage Subscriptions</h2>
            <p>
                <button type="button" id="ti-test-stripe" class="button">Test Stripe Connection</button>
                <button type="button" id="ti-sync-roles" class="button">Sync User Roles (Fix Canceled Subscriptions)</button>
                <span id="ti-stripe-test-result" style="margin-left: 10px;"></span>
                <span id="ti-sync-roles-result" style="margin-left: 10px;"></span>
            </p>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#ti-test-stripe').on('click', function() {
            var btn = $(this);
            var result = $('#ti-stripe-test-result');
            
            btn.prop('disabled', true).text('Testing...');
            result.html('');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'ti_test_stripe_connection',
                    nonce: '<?php echo wp_create_nonce('ti_test_stripe'); ?>'
                },
                success: function(response) {
                    var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Connection failed');
                    if (response && response.success) {
                        result.html('<span style="color: green;">✓ Connection successful!</span>');
                    } else {
                        result.html('<span style="color: red;">✗ ' + msg + '</span>');
                    }
                    btn.prop('disabled', false).text('Test Stripe Connection');
                },
                error: function() {
                    result.html('<span style="color: red;">✗ Test failed</span>');
                    btn.prop('disabled', false).text('Test Stripe Connection');
                }
            });
        });
        
        $('#ti-sync-roles').on('click', function() {
            var btn = $(this);
            var result = $('#ti-sync-roles-result');
            
            if (!confirm('This will revert landlord roles to subscriber for all users with canceled subscriptions. Continue?')) {
                return;
            }
            
            btn.prop('disabled', true).text('Syncing...');
            result.html('');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'ti_sync_user_roles',
                    nonce: '<?php echo wp_create_nonce('ti_sync_roles'); ?>'
                },
                success: function(response) {
                    var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Sync failed');
                    if (response && response.success) {
                        result.html('<span style="color: green;">✓ ' + msg + '</span>');
                    } else {
                        result.html('<span style="color: red;">✗ ' + msg + '</span>');
                    }
                    btn.prop('disabled', false).text('Sync User Roles (Fix Canceled Subscriptions)');
                },
                error: function() {
                    result.html('<span style="color: red;">✗ Sync failed</span>');
                    btn.prop('disabled', false).text('Sync User Roles (Fix Canceled Subscriptions)');
                }
            });
        });
    });
    </script>
    <?php
}

// Members Page
function ti_render_members_page() {
    global $wpdb;
    
    // Get all landlords with membership info
    $landlords = $wpdb->get_results("
        SELECT u.ID, u.user_email, u.display_name, u.user_registered,
               m.subscription_status, m.property_count, m.total_amount, m.next_billing_date
        FROM {$wpdb->users} u
        INNER JOIN {$wpdb->usermeta} um ON u.ID = um.user_id
        LEFT JOIN {$wpdb->prefix}ti_memberships m ON u.ID = m.landlord_id
        WHERE um.meta_key = 'wp_capabilities' AND um.meta_value LIKE '%landlord%'
        ORDER BY u.user_registered DESC
    ");
    ?>
    <div class="wrap">
        <h1>👥 Members</h1>
        
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Properties</th>
                    <th>Amount</th>
                    <th>Next Billing</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($landlords as $landlord) : ?>
                <tr>
                    <td><strong><?php echo esc_html($landlord->display_name); ?></strong></td>
                    <td><?php echo esc_html($landlord->user_email); ?></td>
                    <td>
                        <?php
                        $status = $landlord->subscription_status ?? 'pending';
                        $colors = array(
                            'active' => 'green',
                            'trialing' => 'blue',
                            'past_due' => 'orange',
                            'canceled' => 'red',
                            'pending' => 'gray'
                        );
                        $color = $colors[$status] ?? 'gray';
                        ?>
                        <span style="color: <?php echo $color; ?>;">
                            ● <?php echo ucfirst($status); ?>
                        </span>
                    </td>
                    <td><?php echo esc_html($landlord->property_count ?? 0); ?></td>
                    <td>$<?php echo number_format($landlord->total_amount ?? 0, 2); ?></td>
                    <td>
                        <?php 
                        echo $landlord->next_billing_date 
                            ? date('M j, Y', strtotime($landlord->next_billing_date)) 
                            : '—';
                        ?>
                    </td>
                    <td><?php echo date('M j, Y', strtotime($landlord->user_registered)); ?></td>
                    <td>
                        <a href="<?php echo admin_url('user-edit.php?user_id=' . $landlord->ID); ?>">
                            Edit
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

// AJAX: Test Stripe Connection
add_action('wp_ajax_ti_test_stripe_connection', 'ti_ajax_test_stripe_connection');
function ti_ajax_test_stripe_connection() {
    check_ajax_referer('ti_test_stripe', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    $secret_key = get_option('ti_stripe_secret_key', '');
    
    if (empty($secret_key)) {
        wp_send_json_error(array('message' => 'No secret key configured'));
    }
    
    // Test API call
    $response = wp_remote_get('https://api.stripe.com/v1/balance', array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $secret_key
        )
    ));
    
    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => $response->get_error_message()));
    }
    
    $code = wp_remote_retrieve_response_code($response);
    
    if ($code === 200) {
        wp_send_json_success(array('message' => 'Stripe connection successful!'));
    } else {
        wp_send_json_error(array('message' => 'Invalid API key or connection failed'));
    }
}

// AJAX: Sync User Roles with Membership Status
// This ensures that all users with canceled memberships have their role reverted to subscriber
add_action('wp_ajax_ti_sync_user_roles', 'ti_ajax_sync_user_roles');
function ti_ajax_sync_user_roles() {
    check_ajax_referer('ti_sync_roles', 'nonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized'));
    }
    
    global $wpdb;
    $memberships_table = $wpdb->prefix . 'ti_memberships';
    
    // Get all users with canceled memberships
    $canceled_memberships = $wpdb->get_results("
        SELECT * FROM {$memberships_table} 
        WHERE subscription_status = 'canceled'
    ");
    
    $synced_count = 0;
    foreach ($canceled_memberships as $membership) {
        $user = get_userdata($membership->landlord_id);
        if ($user && in_array('landlord', (array) $user->roles)) {
            $user->remove_role('landlord');
            $user->add_role('subscriber');
            if (function_exists('clean_user_cache')) {
                clean_user_cache($membership->landlord_id);
            }
            $synced_count++;
            ti_log_activity('Sync roles: reverted landlord to subscriber', array('user_id' => $membership->landlord_id));
        }
    }
    
    wp_send_json_success(array(
        'message' => "Synced {$synced_count} user(s) with canceled subscriptions",
        'count' => $synced_count
    ));
}

// AJAX: Cancel Subscription is already defined in functions.php - removed duplicate