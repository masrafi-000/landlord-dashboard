<?php
/**
 * Integrity Shields - Monthly Shield Management
 * File: tenant-integrity/templates/integrity-shields.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$property_id = isset($_GET['property_id']) ? intval($_GET['property_id']) : 0;

$property_manager = new TI_Property_Manager();

// Get properties with active tenants
$properties = $property_manager->get_properties($landlord_id, array('status' => 'tenant_active'));

// Get all shields
global $wpdb;
$shields_table = $wpdb->prefix . 'ti_integrity_shields';
$current_month = ti_get_current_month_year();

if ($property_id > 0) {
    $shields = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$shields_table} WHERE property_id = %d ORDER BY created_at DESC",
        $property_id
    ));
} else {
    $shields = $wpdb->get_results($wpdb->prepare(
        "SELECT s.*, p.street_address, p.city, p.state, a.full_name as tenant_name
        FROM {$shields_table} s
        INNER JOIN {$wpdb->prefix}ti_properties p ON s.property_id = p.id
        LEFT JOIN {$wpdb->prefix}ti_applicants a ON s.tenant_id = a.id
        WHERE p.landlord_id = %d
        ORDER BY s.created_at DESC",
        $landlord_id
    ));
}

// Calculate statistics
$stats = array(
    'total' => 0,
    'active' => 0,
    'completed' => 0,
    'total_discounts' => 0
);

$all_shields = $wpdb->get_results($wpdb->prepare(
    "SELECT s.* FROM {$shields_table} s
    INNER JOIN {$wpdb->prefix}ti_properties p ON s.property_id = p.id
    WHERE p.landlord_id = %d",
    $landlord_id
));

foreach ($all_shields as $shield) {
    $stats['total']++;
    if ($shield->status === 'active') $stats['active']++;
    if ($shield->status === 'completed') $stats['completed']++;
    $stats['total_discounts'] += floatval($shield->discount_applied);
}
?>

<div class="ti-dashboard-header">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h1>🛡️ Monthly Integrity Shields™</h1>
            <p>Track tenant compliance with monthly check-ins</p>
        </div>
        <div>
            <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-outline">
                ← Back to Properties
            </a>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="ti-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
    <div class="ti-stat-card">
        <div class="ti-stat-icon">🛡️</div>
        <div class="ti-stat-value"><?php echo $stats['total']; ?></div>
        <div class="ti-stat-label">Total Shields</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-success);">
        <div class="ti-stat-value" style="color: var(--ti-success);"><?php echo $stats['active']; ?></div>
        <div class="ti-stat-label">Active This Month</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-info);">
        <div class="ti-stat-value" style="color: var(--ti-info);"><?php echo $stats['completed']; ?></div>
        <div class="ti-stat-label">Completed</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-warning);">
        <div class="ti-stat-value" style="color: var(--ti-warning);"><?php echo ti_format_currency($stats['total_discounts']); ?></div>
        <div class="ti-stat-label">Total Discounts Applied</div>
    </div>
</div>

<!-- What is Monthly Integrity Shield -->
<div class="ti-content-card" style="background: linear-gradient(135deg, rgba(74, 144, 226, 0.1), rgba(46, 92, 138, 0.05));">
    <h2>💡 What is the Monthly Integrity Shield™?</h2>
    <p style="margin-bottom: 20px;">
        The Monthly Integrity Shield is a recurring 7-day check-in system for existing tenants. 
        It helps maintain communication, prevents issues from escalating, and rewards tenant compliance.
    </p>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
        <div style="background: white; padding: 20px; border-radius: 8px;">
            <div style="font-size: 32px; margin-bottom: 10px;">📅</div>
            <strong>Monthly Check-ins</strong>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;">
                Tenants complete 7 days of 2-3 minute check-ins each month
            </p>
        </div>
        <div style="background: white; padding: 20px; border-radius: 8px;">
            <div style="font-size: 32px; margin-bottom: 10px;">💰</div>
            <strong>$50 Rent Discount</strong>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;">
                Automatic $50 discount when tenant completes all check-ins
            </p>
        </div>
        <div style="background: white; padding: 20px; border-radius: 8px;">
            <div style="font-size: 32px; margin-bottom: 10px;">📊</div>
            <strong>Compliance Tracking</strong>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;">
                Monitor tenant consistency and identify issues early
            </p>
        </div>
    </div>
</div>

<!-- Activate Shield for Properties -->
<?php if (!empty($properties)) : ?>
<div class="ti-content-card">
    <h2>🏠 Activate Shield for Your Tenants</h2>
    <p style="margin-bottom: 20px;">Select a property to activate the Monthly Integrity Shield™</p>
    
    <div class="ti-properties-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
        <?php foreach ($properties as $property) : 
            // Check if shield already active for this month
            $existing_shield = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$shields_table} WHERE property_id = %d AND month_year = %s",
                $property->id,
                $current_month
            ));
            
            // Get tenant info
            $tenant = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ti_applicants 
                WHERE property_id = %d AND is_selected = 1 
                ORDER BY id DESC LIMIT 1",
                $property->id
            ));
        ?>
        <div class="ti-property-card" style="background: white; border: 2px solid #E0E6ED; border-radius: 10px; padding: 20px;">
            <h3 style="margin: 0 0 10px 0; font-size: 18px; color: #1E3A5F;">
                <?php echo esc_html($property->street_address); ?>
            </h3>
            <p style="margin: 0 0 15px 0; color: #666; font-size: 14px;">
                <?php echo esc_html($property->city); ?>, <?php echo esc_html($property->state); ?>
            </p>
            
            <?php if ($tenant) : ?>
                <p style="margin: 0 0 15px 0; color: #666;">
                    <strong>Tenant:</strong> <?php echo esc_html($tenant->full_name); ?>
                </p>
            <?php endif; ?>
            
            <?php if ($existing_shield) : ?>
                <div class="ti-alert ti-alert-success" style="padding: 10px; margin-bottom: 15px;">
                    <strong>Shield Active</strong><br>
                    Status: <?php echo ucfirst($existing_shield->status); ?><br>
                    Progress: <?php echo $existing_shield->completion_percentage; ?>%
                </div>
                <a href="<?php echo ti_get_dashboard_url('shields'); ?>&property_id=<?php echo $property->id; ?>" 
                   class="ti-btn ti-btn-outline ti-btn-sm" style="width: 100%;">
                    View Details
                </a>
            <?php else : ?>
                <button class="ti-btn ti-btn-primary ti-btn-sm ti-activate-shield" 
                        data-property-id="<?php echo $property->id; ?>"
                        data-tenant-id="<?php echo $tenant ? $tenant->id : 0; ?>"
                        style="width: 100%;">
                    🛡️ Activate Shield
                </button>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php else : ?>
<div class="ti-content-card">
    <div class="ti-empty-state">
        <div class="ti-empty-state-icon">🏠</div>
        <h3>No Active Tenants</h3>
        <p>You need properties with active tenants to use Integrity Shields.</p>
        <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-primary">
            View Properties
        </a>
    </div>
</div>
<?php endif; ?>

<!-- Active Shields List -->
<?php if (!empty($shields)) : ?>
<div class="ti-content-card">
    <h2>📋 Shield History</h2>
    <table class="ti-table">
        <thead>
            <tr>
                <th>Property</th>
                <th>Tenant</th>
                <th>Month</th>
                <th>Status</th>
                <th>Progress</th>
                <th>Discount</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($shields as $shield) : ?>
            <tr>
                <td>
                    <?php echo esc_html($shield->street_address ?? 'N/A'); ?>
                </td>
                <td>
                    <?php echo esc_html($shield->tenant_name ?? 'Unknown'); ?>
                </td>
                <td>
                    <?php echo date('F Y', strtotime($shield->month_year . '-01')); ?>
                </td>
                <td>
                    <?php 
                    $status_badges = array(
                        'active' => '<span class="ti-badge ti-badge-warning">Active</span>',
                        'completed' => '<span class="ti-badge ti-badge-success">Completed</span>',
                        'incomplete' => '<span class="ti-badge ti-badge-danger">Incomplete</span>',
                        'pending' => '<span class="ti-badge ti-badge-secondary">Pending</span>'
                    );
                    echo $status_badges[$shield->status] ?? $status_badges['pending'];
                    ?>
                </td>
                <td>
                    <div class="ti-progress-bar" style="height: 8px; margin: 0;">
                        <div class="ti-progress-fill" style="width: <?php echo $shield->completion_percentage; ?>%;"></div>
                    </div>
                    <?php echo $shield->completion_percentage; ?>%
                </td>
                <td>
                    <?php echo ti_format_currency($shield->discount_applied); ?>
                </td>
                <td>
                    <button class="ti-btn ti-btn-sm ti-btn-outline ti-view-shield-details" 
                            data-shield-id="<?php echo $shield->id; ?>">
                        View Details
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Shield Details Modal -->
<div id="ti-shield-modal" class="ti-modal">
    <div class="ti-modal-content">
        <div class="ti-modal-header">
            <h3>Shield Details</h3>
            <button class="ti-modal-close" onclick="tiCloseModal('ti-shield-modal')">&times;</button>
        </div>
        <div id="shield-details-content">
            <div class="ti-spinner" style="margin: 40px auto;"></div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Activate Shield
    $('.ti-activate-shield').on('click', function() {
        const propertyId = $(this).data('property-id');
        const tenantId = $(this).data('tenant-id');
        const $btn = $(this);
        
        if (!tenantId) {
            alert('No tenant found for this property');
            return;
        }
        
        if (!confirm('Activate Monthly Integrity Shield for this property?\n\nThe tenant will receive instructions to complete 7-day check-ins and qualify for a $50 rent discount.')) {
            return;
        }
        
        $btn.prop('disabled', true).text('Activating...');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_activate_shield',
                property_id: propertyId,
                tenant_id: tenantId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Action completed');
                if (response && response.success) {
                    alert(msg);
                    location.reload();
                } else {
                    alert(msg || 'Failed to activate shield');
                    $btn.prop('disabled', false).text('🛡️ Activate Shield');
                }
            }
        });
    });
    
    // View Shield Details
    $('.ti-view-shield-details').on('click', function() {
        const shieldId = $(this).data('shield-id');
        
        tiOpenModal('ti-shield-modal');
        $('#shield-details-content').html('<div class="ti-spinner" style="margin: 40px auto;"></div>');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_get_shield_details',
                shield_id: shieldId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response && response.success && response.data && response.data.html) {
                    $('#shield-details-content').html(response.data.html);
                } else {
                    $('#shield-details-content').html('<p>Failed to load details</p>');
                }
            }
        });
    });
    
});
</script>