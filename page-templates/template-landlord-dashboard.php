<?php
/*
Template Name: Landlord Dashboard
Template Post Type: page
File: page-templates/template-landlord-dashboard.php
*/

// Security check
if (!is_user_logged_in() || !ti_get_current_landlord_id()) {
    // Redirect to custom login page and include return URL
    $login_url = home_url('/login');
    $redirect_to = urlencode(get_permalink());
    wp_redirect($login_url . '?redirect_to=' . $redirect_to);
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$current_user = wp_get_current_user();
$landlord_name = $current_user->display_name;

// Get current page
$current_page = isset($_GET['ti_page']) ? sanitize_text_field($_GET['ti_page']) : 'dashboard';

// Initialize managers
$property_manager = new TI_Property_Manager();
$membership_manager = new TI_Membership_Manager();

require_once TI_PATH . 'templates/ti-header.php';
?>

<div id="primary" class="content-area ti-dashboard-wrapper">

    <!-- Sidebar Navigation -->
    <aside class="ti-sidebar">
        <div class="ti-sidebar-header">
            <a href="<?php echo ti_get_dashboard_url(); ?>" class="ti-sidebar-logo">
                Tenant Integrity Systems™
            </a>
            <div class="ti-sidebar-user">
                👋 <span>Welcome back, <?php echo esc_html($landlord_name); ?></span>
            </div>
        </div>
        
        <nav>
            <ul class="ti-sidebar-menu">
                <li>
                    <a href="<?php echo ti_get_dashboard_url('dashboard'); ?>" class="<?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                        <span>📊</span> Dashboard
                    </a>
                </li>
                <li>
                    <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="<?php echo $current_page === 'properties' ? 'active' : ''; ?>">
                        <span>🏠</span> Properties
                    </a>
                </li>
                <li>
                    <a href="<?php echo ti_get_dashboard_url('assessments'); ?>" class="<?php echo $current_page === 'assessments' ? 'active' : ''; ?>">
                        <span>📝</span> Assessments
                    </a>
                </li>
                <li>
                    <a href="<?php echo ti_get_dashboard_url('shields'); ?>" class="<?php echo $current_page === 'shields' ? 'active' : ''; ?>">
                        <span>🛡️</span> Integrity Shields
                    </a>
                </li>
                <li>
                    <a href="<?php echo ti_get_dashboard_url('billing'); ?>" class="<?php echo $current_page === 'billing' ? 'active' : ''; ?>">
                        <span>💰</span> Billing
                    </a>
                </li>
                <li>
                    <a href="<?php echo ti_get_dashboard_url('help-tools'); ?>" class="<?php echo $current_page === 'help-tools' ? 'active' : ''; ?>">
                        <span>🛠️</span> Help & Tools
                    </a>
                </li>
                <li>
                    <a href="<?php echo ti_get_dashboard_url('settings'); ?>" class="<?php echo $current_page === 'settings' ? 'active' : ''; ?>">
                        <span>⚙️</span> Account Settings
                    </a>
                </li>
                <li>
                    <a href="<?php echo ti_get_dashboard_url('support'); ?>" class="<?php echo $current_page === 'support' ? 'active' : ''; ?>">
                        <span>❓</span> Support
                    </a>
                </li>
                <li>
                    <a href="<?php echo wp_logout_url(home_url()); ?>">
                        <span>🚪</span> Logout
                    </a>
                </li>
            </ul>
        </nav>
    </aside>
    
    <!-- Main Content Area -->
    <main class="ti-main-content">
        <div class="ti-dashboard-inner">
        <?php
        // Route to appropriate template
        switch ($current_page) {
            case 'dashboard':
                include TI_PATH . 'templates/dashboard-main.php';
                break;
                
            case 'properties':
                include TI_PATH . 'templates/properties-list.php';
                break;
                
            case 'property-add':
                include TI_PATH . 'templates/property-add.php';
                break;
                
            case 'assessments':
                include TI_PATH . 'templates/applicant-status.php';
                break;
                
            case 'invite-applicant':
                include TI_PATH . 'templates/applicant-invite.php';
                break;
                
            case 'view-report':
                include TI_PATH . 'templates/integrity-report.php';
                break;
                
            case 'shields':
                include TI_PATH . 'templates/integrity-shields.php';
                break;
                
            case 'add-tenant':
                include TI_PATH . 'templates/existing-tenant-add.php';
                break;
                
            case 'billing':
                include TI_PATH . 'templates/billing.php';
                break;
                
            case 'help-tools':
                include TI_PATH . 'templates/help-tools.php';
                break;
                
            case 'settings':
                include TI_PATH . 'templates/settings.php';
                break;
                
            case 'support':
                include TI_PATH . 'templates/support.php';
                break;
                
            default:
                include TI_PATH . 'templates/dashboard-main.php';
                break;
        }
        ?>
        
        <!-- Footer -->
        <div class="ti-dashboard-footer">
            <p>© 2025 <strong>RTO Funding LLC</strong> — Licensed use of <strong>Tenant Integrity Systems™</strong></p>
            <p style="font-size: 12px; color: #999; margin-top: 5px;">
                All rights reserved. Authorized use by registered property owners, managers and approved tenants only.
            </p>
        </div>
        </div><!-- .ti-dashboard-inner -->
    </main>

</div>

<?php
require_once TI_PATH . 'templates/ti-footer.php';
?>