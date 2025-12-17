<?php
/**
 * Properties List View
 * File: tenant-integrity/templates/properties-list.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$property_manager = new TI_Property_Manager();
$membership_manager = new TI_Membership_Manager();

// Get properties
$properties = $property_manager->get_properties($landlord_id);
$property_stats = $property_manager->get_statistics($landlord_id);
$membership = $membership_manager->get_summary($landlord_id);

// Get filter
$filter_status = isset($_GET['filter']) ? sanitize_text_field($_GET['filter']) : 'all';
?>

<div class="ti-dashboard-header">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h1>🏠 My Properties</h1>
            <p>Manage all your properties in one place</p>
        </div>
        <div>
            <a href="<?php echo ti_get_dashboard_url('property-add'); ?>" class="ti-btn ti-btn-primary">
                ➕ Add New Property
            </a>
        </div>
    </div>
</div>

<!-- Property Statistics -->
<div class="ti-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
    <div class="ti-stat-card">
        <div class="ti-stat-value" style="color: #2E5C8A;"><?php echo esc_html($property_stats['total']); ?></div>
        <div class="ti-stat-label">Total Properties</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-success);">
        <div class="ti-stat-value" style="color: var(--ti-success);"><?php echo esc_html($property_stats['tenant_active']); ?></div>
        <div class="ti-stat-label">Active Tenants</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-warning);">
        <div class="ti-stat-value" style="color: var(--ti-warning);"><?php echo esc_html($property_stats['in_process']); ?></div>
        <div class="ti-stat-label">In Process</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-secondary);">
        <div class="ti-stat-value" style="color: var(--ti-secondary);"><?php echo esc_html($property_stats['vacant']); ?></div>
        <div class="ti-stat-label">Vacant</div>
    </div>
</div>

<!-- Membership Info -->
<?php if ($membership && $membership['membership']) : ?>
<div class="ti-alert ti-alert-info">
    <strong>Membership Status:</strong> 
    <?php echo $membership['status_badge']; ?>
    | 
    <strong>Properties Allowed:</strong> <?php echo esc_html($membership['membership']->property_count); ?>
    | 
    <strong>Currently Used:</strong> <?php echo esc_html($membership['current_properties']); ?>
    <?php if ($membership['available_slots'] > 0) : ?>
        | <strong>Available Slots:</strong> <?php echo esc_html($membership['available_slots']); ?>
    <?php else : ?>
        | <a href="<?php echo ti_get_dashboard_url('billing'); ?>">Add More Slots</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="ti-content-card">
    <div class="ti-d-flex ti-justify-between ti-align-center ti-mb-2">
        <h2>Property List</h2>
        <div class="ti-d-flex ti-gap-1">
            <a href="<?php echo ti_get_dashboard_url('properties'); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'all' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                All
            </a>
            <a href="<?php echo add_query_arg('filter', 'vacant', ti_get_dashboard_url('properties')); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'vacant' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                Vacant
            </a>
            <a href="<?php echo add_query_arg('filter', 'in_process', ti_get_dashboard_url('properties')); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'in_process' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                In Process
            </a>
            <a href="<?php echo add_query_arg('filter', 'tenant_active', ti_get_dashboard_url('properties')); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'tenant_active' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                Active
            </a>
        </div>
    </div>
    
    <?php
    // Filter properties
    if ($filter_status !== 'all') {
        $properties = array_filter($properties, function($p) use ($filter_status) {
            return $p->status === $filter_status;
        });
    }
    ?>
    
    <?php if (!empty($properties)) : ?>
    <div class="ti-properties-grid">
        <?php foreach ($properties as $property) : 
            // Get applicants for this property
            global $wpdb;
            $applicants_table = $wpdb->prefix . 'ti_applicants';
            $applicant_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$applicants_table} WHERE property_id = %d",
                $property->id
            ));
        ?>
        <div class="ti-property-card" id="property-<?php echo $property->id; ?>">
            <div class="ti-property-header">
                <div class="ti-property-icon">🏠</div>
                <div class="ti-property-status">
                    <?php echo ti_get_status_badge($property->status); ?>
                </div>
            </div>
            
            <div class="ti-property-details">
                <h3><?php echo esc_html($property->street_address); ?></h3>
                <?php if ($property->unit_apt) : ?>
                    <p class="ti-property-unit">Unit <?php echo esc_html($property->unit_apt); ?></p>
                <?php endif; ?>
                <p class="ti-property-location">
                    📍 <?php echo esc_html($property->city); ?>, <?php echo esc_html($property->state); ?> <?php echo esc_html($property->zip_code); ?>
                </p>
                
                <div class="ti-property-meta">
                    <span>📅 Added: <?php echo date('M j, Y', strtotime($property->created_at)); ?></span>
                    <?php if ($applicant_count > 0) : ?>
                        <span>👥 <?php echo esc_html($applicant_count); ?> Applicant<?php echo $applicant_count > 1 ? 's' : ''; ?></span>
                    <?php endif; ?>
                </div>
                
                <?php if ($property->status === 'in_process' && $property->process_day > 0) : ?>
                    <div class="ti-progress-bar">
                        <div class="ti-progress-fill" style="width: <?php echo ($property->process_day / 7 * 100); ?>%;"></div>
                        <span class="ti-progress-text">Day <?php echo esc_html($property->process_day); ?> of 7</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="ti-property-actions">
                <?php if ($property->status === 'vacant') : ?>
                    <a href="<?php echo ti_get_dashboard_url('invite-applicant'); ?>&property_id=<?php echo $property->id; ?>" 
                       class="ti-btn ti-btn-primary ti-btn-sm">
                        📧 Invite Applicant
                    </a>
                <?php elseif ($property->status === 'waiting_approval') : ?>
                    <a href="<?php echo ti_get_dashboard_url('assessments'); ?>?property_id=<?php echo $property->id; ?>" 
                       class="ti-btn ti-btn-success ti-btn-sm">
                        ✅ Review Applications
                    </a>
                <?php elseif ($property->status === 'in_process') : ?>
                    <a href="<?php echo ti_get_dashboard_url('assessments'); ?>?property_id=<?php echo $property->id; ?>" 
                       class="ti-btn ti-btn-primary ti-btn-sm">
                        👀 View Progress
                    </a>
                <?php elseif ($property->status === 'tenant_active') : ?>
                    <a href="<?php echo ti_get_dashboard_url('shields'); ?>?property_id=<?php echo $property->id; ?>" 
                       class="ti-btn ti-btn-primary ti-btn-sm">
                        🛡️ View Shield
                    </a>
                <?php endif; ?>
                
                <button class="ti-btn ti-btn-outline ti-btn-sm ti-edit-property" 
                        data-property-id="<?php echo $property->id; ?>">
                    ✏️ Edit
                </button>
                
                <button class="ti-btn ti-btn-danger ti-btn-sm ti-delete-property" 
                        data-property-id="<?php echo $property->id; ?>">
                    🗑️ Delete
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else : ?>
    <div class="ti-empty-state">
        <div class="ti-empty-state-icon">🏠</div>
        <h3>No Properties Found</h3>
        <p>
            <?php if ($filter_status !== 'all') : ?>
                No properties with status "<?php echo esc_html(ucfirst(str_replace('_', ' ', $filter_status))); ?>"
            <?php else : ?>
                Get started by adding your first property
            <?php endif; ?>
        </p>
        <?php if ($filter_status === 'all') : ?>
        <a href="<?php echo ti_get_dashboard_url('property-add'); ?>" class="ti-btn ti-btn-primary">
            ➕ Add Your First Property
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Edit Property Modal -->
<div id="ti-edit-modal" class="ti-modal">
    <div class="ti-modal-content">
        <div class="ti-modal-header">
            <h3>Edit Property</h3>
            <button class="ti-modal-close" onclick="tiCloseModal('ti-edit-modal')">&times;</button>
        </div>
        <form id="ti-edit-property-form">
            <div class="ti-form-group">
                <label class="ti-form-label">Street Address <span class="required">*</span></label>
                <input type="text" name="street_address" class="ti-form-input" required>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">City <span class="required">*</span></label>
                <input type="text" name="city" class="ti-form-input" required>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">State <span class="required">*</span></label>
                <select name="state" class="ti-form-select" required>
                    <option value="">Select State</option>
                    <?php foreach (ti_get_state_options() as $code => $name) : ?>
                        <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">ZIP Code <span class="required">*</span></label>
                <input type="text" name="zip_code" class="ti-form-input" required>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">Unit / Apt (optional)</label>
                <input type="text" name="unit_apt" class="ti-form-input">
            </div>
            
            <input type="hidden" name="property_id" id="edit-property-id">
            <input type="hidden" name="action" value="ti_update_property">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ti_ajax_nonce'); ?>">
            
            <div class="ti-d-flex ti-gap-1 ti-mt-2">
                <button type="submit" class="ti-btn ti-btn-primary">Save Changes</button>
                <button type="button" class="ti-btn ti-btn-secondary" onclick="tiCloseModal('ti-edit-modal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.ti-properties-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.ti-property-card {
    background: white;
    border: 2px solid #E0E6ED;
    border-radius: 10px;
    padding: 20px;
    transition: all 0.3s ease;
}

.ti-property-card:hover {
    border-color: #4A90E2;
    box-shadow: 0 5px 15px rgba(46, 92, 138, 0.1);
    transform: translateY(-3px);
}

.ti-property-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.ti-property-icon {
    font-size: 32px;
}

.ti-property-details h3 {
    font-size: 18px;
    color: #1E3A5F;
    margin: 0 0 5px 0;
    font-weight: 600;
}

.ti-property-unit {
    color: #666;
    font-size: 14px;
    margin: 0 0 8px 0;
}

.ti-property-location {
    color: #666;
    font-size: 14px;
    margin: 0 0 15px 0;
}

.ti-property-meta {
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 15px 0;
    border-top: 1px solid #E0E6ED;
    border-bottom: 1px solid #E0E6ED;
    margin-bottom: 15px;
}

.ti-property-meta span {
    font-size: 13px;
    color: #666;
}

.ti-property-actions {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.ti-progress-bar {
    background: #E0E6ED;
    border-radius: 10px;
    height: 30px;
    position: relative;
    overflow: hidden;
    margin: 15px 0;
}

.ti-progress-fill {
    background: linear-gradient(90deg, #4A90E2, #2E5C8A);
    height: 100%;
    transition: width 0.3s ease;
}

.ti-progress-text {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-weight: 600;
    font-size: 12px;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
}
</style>

<script>
jQuery(document).ready(function($) {
    // Edit Property
    $('.ti-edit-property').on('click', function() {
        const propertyId = $(this).data('property-id');
        
        // Get property data
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_get_property_data',
                property_id: propertyId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    const property = response.data.property;
                    $('#ti-edit-property-form input[name="street_address"]').val(property.street_address);
                    $('#ti-edit-property-form input[name="city"]').val(property.city);
                    $('#ti-edit-property-form select[name="state"]').val(property.state);
                    $('#ti-edit-property-form input[name="zip_code"]').val(property.zip_code);
                    $('#ti-edit-property-form input[name="unit_apt"]').val(property.unit_apt);
                    $('#edit-property-id').val(property.id);
                    
                    tiOpenModal('ti-edit-modal');
                }
            }
        });
    });
    
    // Update Property Form Submit
    $('#ti-edit-property-form').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize(),
            success: function(response) {
                if (response.success) {
                    alert('Property updated successfully!');
                    location.reload();
                } else {
                    var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to update property');
                    alert(msg);
                }
            }
        });
    });
    
    // Delete Property
    $('.ti-delete-property').on('click', function() {
        if (!confirm('Are you sure you want to delete this property?')) {
            return;
        }
        
        const propertyId = $(this).data('property-id');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_delete_property',
                property_id: propertyId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response.success) {
                    alert('Property deleted successfully!');
                    location.reload();
                } else {
                    var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to delete property');
                    alert(msg);
                }
            }
        });
    });
});

function tiOpenModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function tiCloseModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}
</script>