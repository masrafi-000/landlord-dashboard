<?php
/**
 * Dashboard Main View
 * File: tenant-integrity/templates/dashboard-main.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$current_user = wp_get_current_user();

// Get statistics
$property_manager = new TI_Property_Manager();
$property_stats = $property_manager->get_statistics($landlord_id);

// Get assessment statistics
global $wpdb;
$assessments_table = $wpdb->prefix . 'ti_assessments';
$applicants_table = $wpdb->prefix . 'ti_applicants';

// Active assessments (in progress)
$active_assessments = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(DISTINCT a.id) 
    FROM {$applicants_table} a
    INNER JOIN {$wpdb->prefix}ti_properties p ON a.property_id = p.id
    WHERE p.landlord_id = %d 
    AND a.status = 'in_progress'
    AND a.type = 'applicant'",
    $landlord_id
));

// Completed assessments (waiting for review)
$completed_assessments = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(DISTINCT a.id) 
    FROM {$applicants_table} a
    INNER JOIN {$wpdb->prefix}ti_properties p ON a.property_id = p.id
    WHERE p.landlord_id = %d 
    AND a.status = 'completed'",
    $landlord_id
));

// Active Integrity Shields
$shields_table = $wpdb->prefix . 'ti_integrity_shields';
$active_shields = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) 
    FROM {$shields_table} s
    INNER JOIN {$wpdb->prefix}ti_properties p ON s.property_id = p.id
    WHERE p.landlord_id = %d 
    AND s.status = 'active'",
    $landlord_id
));

// Average tenant score
$reports_table = $wpdb->prefix . 'ti_reports';
$average_score = $wpdb->get_var($wpdb->prepare(
    "SELECT AVG(r.integrity_score) 
    FROM {$reports_table} r
    INNER JOIN {$wpdb->prefix}ti_properties p ON r.property_id = p.id
    WHERE p.landlord_id = %d 
    AND r.integrity_score IS NOT NULL",
    $landlord_id
));
$average_score = $average_score ? round($average_score) : 0;

// Total rent discounts applied this month
$current_month = ti_get_current_month_year();
$total_discounts = $wpdb->get_var($wpdb->prepare(
    "SELECT SUM(s.discount_applied) 
    FROM {$shields_table} s
    INNER JOIN {$wpdb->prefix}ti_properties p ON s.property_id = p.id
    WHERE p.landlord_id = %d 
    AND s.month_year = %s
    AND s.status = 'completed'",
    $landlord_id,
    $current_month
));
$total_discounts = $total_discounts ? floatval($total_discounts) : 0;

// Recent activity
$recent_properties = $property_manager->get_properties($landlord_id);
$recent_properties = array_slice($recent_properties, 0, 5);
?>

<div class="ti-dashboard-header">
    <h1>👋 Welcome back, <?php echo esc_html($current_user->display_name); ?></h1>
    <p>Here's a summary of your properties and tenant integrity performance.</p>
</div>

<!-- Statistics Cards -->
<div class="ti-stats-grid">
    <div class="ti-stat-card">
        <div class="ti-stat-icon">📝</div>
        <div class="ti-stat-value"><?php echo esc_html($active_assessments); ?> / <?php echo esc_html($completed_assessments); ?></div>
        <div class="ti-stat-label">Active Assessments</div>
        <p style="font-size: 13px; color: #666; margin-top: 10px;">
            <?php echo esc_html($active_assessments); ?> Running / <?php echo esc_html($completed_assessments); ?> Completed
        </p>
    </div>
    
    <div class="ti-stat-card">
        <div class="ti-stat-icon">👥</div>
        <div class="ti-stat-value"><?php echo esc_html($active_shields); ?></div>
        <div class="ti-stat-label">Active Integrity Shields</div>
        <p style="font-size: 13px; color: #666; margin-top: 10px;">
            <?php echo esc_html($active_shields); ?> Tenants Participating
        </p>
    </div>
    
    <div class="ti-stat-card">
        <div class="ti-stat-icon">📊</div>
        <div class="ti-stat-value"><?php echo esc_html($average_score); ?> / 100</div>
        <div class="ti-stat-label">Average Tenant Score</div>
        <p style="font-size: 13px; color: #666; margin-top: 10px;">
            Based on completed assessments
        </p>
    </div>
    
    <div class="ti-stat-card">
        <div class="ti-stat-icon">💰</div>
        <div class="ti-stat-value"><?php echo ti_format_currency($total_discounts); ?></div>
        <div class="ti-stat-label">Total Rent Discounts Applied</div>
        <p style="font-size: 13px; color: #666; margin-top: 10px;">
            This Month
        </p>
    </div>
</div>

<!-- Quick Actions -->
<div class="ti-content-card">
    <h2>⚡ Quick Actions</h2>
    <div class="ti-d-flex ti-gap-2" style="flex-wrap: wrap;">
        <a href="<?php echo ti_get_dashboard_url('property-add'); ?>" class="ti-btn ti-btn-primary">
            ➕ Add New Property
        </a>
        <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-outline">
            🏠 View All Properties
        </a>
        <a href="<?php echo ti_get_dashboard_url('assessments'); ?>" class="ti-btn ti-btn-outline">
            📝 View Assessments
        </a>
        <a href="<?php echo ti_get_dashboard_url('help-tools'); ?>" class="ti-btn ti-btn-outline">
            🛠️ Message Templates
        </a>
    </div>
</div>

<!-- Property Overview -->
<div class="ti-content-card">
    <div class="ti-d-flex ti-justify-between ti-align-center ti-mb-2">
        <h2>🏠 Property Overview</h2>
        <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-sm ti-btn-outline">
            View All
        </a>
    </div>
    
    <div class="ti-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
        <div style="background: rgba(123, 198, 126, 0.1); padding: 20px; border-radius: 8px; border-left: 4px solid var(--ti-success);">
            <div style="font-size: 28px; font-weight: 700; color: var(--ti-success);">
                <?php echo esc_html($property_stats['tenant_active']); ?>
            </div>
            <div style="font-size: 14px; color: #666; margin-top: 5px;">Active Tenants</div>
        </div>
        
        <div style="background: rgba(245, 176, 65, 0.1); padding: 20px; border-radius: 8px; border-left: 4px solid var(--ti-warning);">
            <div style="font-size: 28px; font-weight: 700; color: var(--ti-warning);">
                <?php echo esc_html($property_stats['in_process']); ?>
            </div>
            <div style="font-size: 14px; color: #666; margin-top: 5px;">In Process</div>
        </div>
        
        <div style="background: rgba(149, 165, 166, 0.1); padding: 20px; border-radius: 8px; border-left: 4px solid var(--ti-secondary);">
            <div style="font-size: 28px; font-weight: 700; color: var(--ti-secondary);">
                <?php echo esc_html($property_stats['vacant']); ?>
            </div>
            <div style="font-size: 14px; color: #666; margin-top: 5px;">Vacant</div>
        </div>
    </div>
</div>

<!-- Recent Properties -->
<?php if (!empty($recent_properties)) : ?>
<div class="ti-content-card">
    <h2>📋 Recent Properties</h2>
    <table class="ti-table">
        <thead>
            <tr>
                <th>Address</th>
                <th>Status</th>
                <th>Added</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recent_properties as $property) : ?>
            <tr>
                <td>
                    <strong><?php echo esc_html($property->street_address); ?></strong>
                    <?php if ($property->unit_apt) : ?>
                        <span style="color: #666;"> - Unit <?php echo esc_html($property->unit_apt); ?></span>
                    <?php endif; ?>
                    <br>
                    <small style="color: #666;">
                        <?php echo esc_html($property->city); ?>, <?php echo esc_html($property->state); ?> <?php echo esc_html($property->zip_code); ?>
                    </small>
                </td>
                <td><?php echo ti_get_status_badge($property->status); ?></td>
                <td>
                    <?php echo date('M j, Y', strtotime($property->created_at)); ?>
                </td>
                <td>
                    <div class="ti-table-actions">
                        <?php if ($property->status === 'vacant') : ?>
                            <a href="<?php echo ti_get_dashboard_url('invite-applicant'); ?>&property_id=<?php echo $property->id; ?>" 
                               class="ti-btn ti-btn-sm ti-btn-primary">
                                Invite Applicant
                            </a>
                        <?php elseif ($property->status === 'waiting_approval') : ?>
                            <a href="<?php echo ti_get_dashboard_url('assessments'); ?>?property_id=<?php echo $property->id; ?>" 
                               class="ti-btn ti-btn-sm ti-btn-success">
                                Review Applications
                            </a>
                        <?php else : ?>
                            <a href="<?php echo ti_get_dashboard_url('properties'); ?>#property-<?php echo $property->id; ?>" 
                               class="ti-btn ti-btn-sm ti-btn-outline">
                                View Details
                            </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else : ?>
<div class="ti-content-card">
    <div class="ti-empty-state">
        <div class="ti-empty-state-icon">🏠</div>
        <h3>No Properties Yet</h3>
        <p>Get started by adding your first property to begin managing tenant integrity.</p>
        <a href="<?php echo ti_get_dashboard_url('property-add'); ?>" class="ti-btn ti-btn-primary">
            ➕ Add Your First Property
        </a>
    </div>
</div>
<?php endif; ?>

<!-- Invite Property Manager Section -->
<?php if ($property_stats['total'] > 0) : ?>
<div class="ti-content-card" style="background: linear-gradient(135deg, rgba(46, 92, 138, 0.1), rgba(74, 144, 226, 0.1)); border: 2px solid var(--ti-primary-light);">
    <h2>👨‍💼 Invite your Property Manager</h2>
    <p style="color: #666; margin-bottom: 20px;">
        Collaborate with your property manager by giving them access to your dashboard.
    </p>
    <button class="ti-btn ti-btn-primary" onclick="alert('Property Manager invitation feature coming soon!')">
        📧 Send Invitation
    </button>
</div>
<?php endif; ?>