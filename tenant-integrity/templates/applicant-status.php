<?php
/**
 * Applicant Status / Assessments List
 * File: tenant-integrity/templates/applicant-status.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$property_id = isset($_GET['property_id']) ? intval($_GET['property_id']) : 0;

$assessment_handler = new TI_Assessment_Handler();

// Get applicants
if ($property_id > 0) {
    $applicants = $assessment_handler->get_applicants_by_property($property_id);
} else {
    $applicants = $assessment_handler->get_landlord_applicants($landlord_id);
}

// Filter by status
$filter_status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'all';
if ($filter_status !== 'all') {
    $applicants = array_filter($applicants, function($a) use ($filter_status) {
        return $a->status === $filter_status;
    });
}

// Get statistics
$stats = array(
    'total' => count($assessment_handler->get_landlord_applicants($landlord_id)),
    'in_progress' => 0,
    'completed' => 0,
    'approved' => 0,
    'declined' => 0
);

foreach ($assessment_handler->get_landlord_applicants($landlord_id) as $app) {
    if (isset($stats[$app->status])) {
        $stats[$app->status]++;
    }
}
?>

<div class="ti-dashboard-header">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h1>📝 Applicant Assessments</h1>
            <p>Track and manage all your tenant integrity assessments</p>
        </div>
        <div>
            <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-outline">
                ← Back to Properties
            </a>
        </div>
    </div>
</div>

<!-- Statistics -->
<div class="ti-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
    <div class="ti-stat-card">
        <div class="ti-stat-value" style="color: #2E5C8A;"><?php echo $stats['total']; ?></div>
        <div class="ti-stat-label">Total Assessments</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-warning);">
        <div class="ti-stat-value" style="color: var(--ti-warning);"><?php echo $stats['in_progress']; ?></div>
        <div class="ti-stat-label">In Progress</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-info);">
        <div class="ti-stat-value" style="color: var(--ti-info);"><?php echo $stats['completed']; ?></div>
        <div class="ti-stat-label">Awaiting Review</div>
    </div>
    
    <div class="ti-stat-card" style="border-left: 4px solid var(--ti-success);">
        <div class="ti-stat-value" style="color: var(--ti-success);"><?php echo $stats['approved']; ?></div>
        <div class="ti-stat-label">Approved</div>
    </div>
</div>

<!-- Filters -->
<div class="ti-content-card">
    <div class="ti-d-flex ti-justify-between ti-align-center ti-mb-2">
        <h2>Assessment List</h2>
        <div class="ti-d-flex ti-gap-1">
            <a href="<?php echo ti_get_dashboard_url('assessments'); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'all' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                All
            </a>
            <a href="<?php echo add_query_arg('status', 'in_progress', ti_get_dashboard_url('assessments')); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'in_progress' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                In Progress
            </a>
            <a href="<?php echo add_query_arg('status', 'completed', ti_get_dashboard_url('assessments')); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'completed' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                Completed
            </a>
            <a href="<?php echo add_query_arg('status', 'approved', ti_get_dashboard_url('assessments')); ?>" 
               class="ti-btn ti-btn-sm <?php echo $filter_status === 'approved' ? 'ti-btn-primary' : 'ti-btn-outline'; ?>">
                Approved
            </a>
        </div>
    </div>
    
    <?php if (!empty($applicants)) : ?>
    <table class="ti-table">
        <thead>
            <tr>
                <th>Applicant</th>
                <th>Property</th>
                <th>Status</th>
                <th>Progress</th>
                <th>Score</th>
                <th>Started</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($applicants as $applicant) : 
                global $wpdb;
                
                // Get progress
                $completed_days = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}ti_assessments 
                    WHERE applicant_id = %d AND is_completed = 1",
                    $applicant->id
                ));
                
                // Get score
                $score = function_exists('ti_calculate_integrity_score') ? ti_calculate_integrity_score($applicant->id) : null;
                
                // Property address
                $property_address = $applicant->street_address;
                if (isset($applicant->city)) {
                    $property_address .= ', ' . $applicant->city;
                }
            ?>
            <tr>
                <td>
                    <strong><?php echo esc_html($applicant->full_name); ?></strong><br>
                    <small style="color: #666;">
                        📱 <?php echo esc_html(ti_format_phone_number($applicant->mobile_number)); ?>
                    </small>
                </td>
                <td>
                    <?php echo esc_html($property_address); ?>
                </td>
                <td>
                    <?php echo ti_get_applicant_status_badge($applicant->status); ?>
                </td>
                <td>
                    <div class="ti-progress-bar" style="height: 8px; margin: 0;">
                        <div class="ti-progress-fill" style="width: <?php echo ($completed_days / 7 * 100); ?>%;"></div>
                    </div>
                    <small style="color: #666;"><?php echo $completed_days; ?> / 7 days</small>
                </td>
                <td>
                    <?php if ($score !== null) : ?>
                        <strong style="color: <?php echo $score >= 80 ? 'var(--ti-success)' : ($score >= 60 ? 'var(--ti-warning)' : 'var(--ti-danger)'); ?>">
                            <?php echo $score; ?> / 100
                        </strong>
                    <?php else : ?>
                        <span style="color: #999;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($applicant->assessment_start_date) : ?>
                        <?php echo date('M j, Y', strtotime($applicant->assessment_start_date)); ?>
                    <?php else : ?>
                        <span style="color: #999;">Not started</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="ti-table-actions">
                        <?php if ($applicant->status === 'completed') : ?>
                            <a href="<?php echo ti_get_dashboard_url('view-report'); ?>&applicant_id=<?php echo $applicant->id; ?>" 
                               class="ti-btn ti-btn-sm ti-btn-primary">
                                📊 View Report
                            </a>
                        <?php elseif ($applicant->status === 'in_progress') : ?>
                            <button class="ti-btn ti-btn-sm ti-btn-outline ti-view-progress" 
                                    data-applicant-id="<?php echo $applicant->id; ?>">
                                👀 View Progress
                            </button>
                        <?php elseif ($applicant->status === 'approved') : ?>
                            <a href="<?php echo ti_get_dashboard_url('view-report'); ?>&applicant_id=<?php echo $applicant->id; ?>" 
                               class="ti-btn ti-btn-sm ti-btn-outline">
                                📊 View Report
                            </a>
                            <?php if (!$applicant->is_selected) : ?>
                            <button class="ti-btn ti-btn-sm ti-btn-success ti-select-tenant" 
                                    data-applicant-id="<?php echo $applicant->id; ?>">
                                ✅ Select as Tenant
                            </button>
                            <?php else : ?>
                            <span class="ti-badge ti-badge-success">Selected</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else : ?>
    <div class="ti-empty-state">
        <div class="ti-empty-state-icon">📝</div>
        <h3>No Assessments Yet</h3>
        <p>Start inviting applicants to see their assessments here.</p>
        <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-primary">
            View Properties
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- Progress Modal -->
<div id="ti-progress-modal" class="ti-modal">
    <div class="ti-modal-content">
        <div class="ti-modal-header">
            <h3>Assessment Progress</h3>
            <button class="ti-modal-close" onclick="tiCloseModal('ti-progress-modal')">&times;</button>
        </div>
        <div id="progress-content">
            <div class="ti-spinner" style="margin: 40px auto;"></div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // View Progress
    $('.ti-view-progress').on('click', function() {
        const applicantId = $(this).data('applicant-id');
        
        tiOpenModal('ti-progress-modal');
        $('#progress-content').html('<div class="ti-spinner" style="margin: 40px auto;"></div>');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_get_assessment_progress',
                applicant_id: applicantId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                if (response && response.success) {
                    let html = '<div class="ti-progress-tracker">';
                    html += '<ul class="progress-tracker">';
                    
                    var days = (response && response.data && response.data.days) ? response.data.days : (response && response.days ? response.days : {});
                    var curday = (response && response.data && response.data.current_day) ? response.data.current_day : (response && response.current_day ? response.current_day : 1);
                    for (let i = 1; i <= 7; i++) {
                        const day = days[i];
                        let className = 'progress-day';
                        if (day && day.is_completed) {
                            className += ' completed';
                        } else if (i === response.data.current_day) {
                            className += ' current';
                        }
                        html += '<li class="' + className + '">' + i + '</li>';
                    }
                    
                    html += '</ul>';
                    html += '<p style="text-align: center; margin-top: 20px;">Day ' + curday + ' of 7</p>';
                    html += '</div>';
                    
                    $('#progress-content').html(html);
                } else {
                    $('#progress-content').html('<p>Failed to load progress</p>');
                }
            }
        });
    });
    
    // Select Tenant
    $('.ti-select-tenant').on('click', function() {
        if (!confirm('Are you sure you want to select this applicant as your tenant?')) {
            return;
        }
        
        const applicantId = $(this).data('applicant-id');
        const $btn = $(this);
        
        $btn.prop('disabled', true).text('Selecting...');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_select_tenant',
                applicant_id: applicantId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : null);
                if (response && response.success) {
                    alert(msg || 'Tenant selected');
                    location.reload();
                } else {
                    alert(msg || 'Failed to select tenant');
                    $btn.prop('disabled', false).text('✅ Select as Tenant');
                }
            }
        });
    });
    
});
</script>

<style>
.progress-tracker {
    display: flex;
    justify-content: space-between;
    margin: 30px 0;
    padding: 0;
    list-style: none;
}

.progress-day {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #E0E6ED;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #666;
}

.progress-day.completed {
    background: #7BC67E;
    color: white;
}

.progress-day.current {
    background: #4A90E2;
    color: white;
    box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.2);
}
</style>