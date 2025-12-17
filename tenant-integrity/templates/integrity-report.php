<?php
/**
 * Integrity Report View
 * File: tenant-integrity/templates/integrity-report.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$applicant_id = isset($_GET['applicant_id']) ? intval($_GET['applicant_id']) : 0;

if (!$applicant_id) {
    wp_redirect(ti_get_dashboard_url('assessments'));
    exit;
}

$report_generator = new TI_Report_Generator();
$report = $report_generator->get_report($applicant_id);

if (!$report) {
    // Generate report if not exists
    $report_generator->generate_assessment_report($applicant_id);
    $report = $report_generator->get_report($applicant_id);
}

if (!$report) {
    wp_redirect(ti_get_dashboard_url('assessments'));
    exit;
}

$data = $report->report_data;
$score = $report->integrity_score;
$recommendation = TI_Report_Generator::get_recommendation($score);

// Mark as viewed
if (!$report->viewed_by_landlord) {
    $report_generator->mark_as_viewed($report->id, $landlord_id);
}

// Check if applicant is approved/declined
global $wpdb;
$applicant = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}ti_applicants WHERE id = %d",
    $applicant_id
));
?>

<!-- Confidential Disclaimer (First Time) -->
<?php if (!isset($_GET['confirmed'])) : ?>
<div class="ti-modal active" id="disclaimer-modal" style="z-index: 99999;">
    <div class="ti-modal-content" style="max-width: 600px;">
        <div style="text-align: center; padding: 20px;">
            <div style="font-size: 64px; margin-bottom: 20px;">🔒</div>
            <h2 style="color: #1E3A5F; margin: 0 0 20px 0;">Confidential Report Disclaimer</h2>
            <div style="background: #F8F9FA; padding: 20px; border-radius: 8px; text-align: left; margin: 20px 0;">
                <p style="margin: 0 0 15px 0; color: #333;">
                    <strong>This report contains confidential behavioral data licensed to you as the property owner or manager.</strong>
                </p>
                <ul style="margin: 0; padding-left: 20px; color: #666;">
                    <li>Redistribution or copying is not allowed</li>
                    <li>This data is for your decision-making only</li>
                    <li>Sharing violates licensing terms</li>
                    <li>All information is protected by privacy laws</li>
                </ul>
            </div>
            <a href="<?php echo add_query_arg('confirmed', '1'); ?>" 
               class="ti-btn ti-btn-primary" 
               style="display: inline-block; padding: 14px 32px; font-size: 16px;">
                I Understand - Continue to Report
            </a>
        </div>
    </div>
</div>
<?php else : ?>

<div class="ti-dashboard-header">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h1>📊 Integrity Report</h1>
            <p>Complete 7-Day Assessment Results</p>
        </div>
        <div>
            <a href="<?php echo ti_get_dashboard_url('assessments'); ?>" class="ti-btn ti-btn-outline">
                ← Back to Assessments
            </a>
        </div>
    </div>
</div>

<!-- Report Header -->
<div class="ti-content-card" style="background: linear-gradient(135deg, <?php echo $recommendation['color']; ?>15, <?php echo $recommendation['color']; ?>05);">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h2 style="margin: 0 0 5px 0;"><?php echo esc_html($data['applicant']['full_name']); ?></h2>
            <p style="margin: 0; color: #666;">
                📱 <?php echo esc_html(ti_format_phone_number($data['applicant']['mobile_number'])); ?>
                <?php if ($data['applicant']['email']) : ?>
                    | 📧 <?php echo esc_html($data['applicant']['email']); ?>
                <?php endif; ?>
            </p>
            <p style="margin: 10px 0 0 0; color: #666;">
                📍 <?php echo esc_html($data['property']['street_address']); ?>
                <?php if ($data['property']['unit_apt']) : ?>
                    , Unit <?php echo esc_html($data['property']['unit_apt']); ?>
                <?php endif; ?>
                <br>
                <?php echo esc_html($data['property']['city']); ?>, <?php echo esc_html($data['property']['state']); ?> <?php echo esc_html($data['property']['zip_code']); ?>
            </p>
        </div>
        <div style="text-align: center;">
            <div style="font-size: 72px; font-weight: 700; color: <?php echo TI_Report_Generator::get_score_color($score); ?>;">
                <?php echo esc_html($score); ?>
            </div>
            <div style="font-size: 18px; font-weight: 600; color: <?php echo TI_Report_Generator::get_score_color($score); ?>;">
                <?php echo TI_Report_Generator::get_score_label($score); ?>
            </div>
        </div>
    </div>
</div>

<!-- Recommendation -->
<div class="ti-content-card" style="background: <?php echo $recommendation['color']; ?>15; border-left: 4px solid <?php echo $recommendation['color']; ?>;">
    <div style="font-size: 48px; margin-bottom: 15px;"><?php echo $recommendation['icon']; ?></div>
    <h3 style="margin: 0 0 10px 0; color: <?php echo $recommendation['color']; ?>;">
        <?php echo esc_html($recommendation['text']); ?>
    </h3>
    <p style="margin: 0; font-size: 16px; color: #666;">
        <?php echo esc_html($recommendation['description']); ?>
    </p>
</div>

<!-- Key Metrics -->
<div class="ti-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
    <div class="ti-stat-card">
        <div class="ti-stat-icon">✅</div>
        <div class="ti-stat-value"><?php echo $data['metrics']['completed_days']; ?> / 7</div>
        <div class="ti-stat-label">Days Completed</div>
    </div>
    
    <div class="ti-stat-card">
        <div class="ti-stat-icon">📊</div>
        <div class="ti-stat-value"><?php echo $data['metrics']['completion_rate']; ?>%</div>
        <div class="ti-stat-label">Completion Rate</div>
    </div>
    
    <div class="ti-stat-card">
        <div class="ti-stat-icon">🎯</div>
        <div class="ti-stat-value"><?php echo $data['metrics']['consistency_score']; ?></div>
        <div class="ti-stat-label">Consistency Score</div>
    </div>
    
    <div class="ti-stat-card">
        <div class="ti-stat-icon">✍️</div>
        <div class="ti-stat-value"><?php echo $data['metrics']['avg_response_length']; ?></div>
        <div class="ti-stat-label">Avg Response Length</div>
    </div>
</div>

<!-- Assessment Timeline -->
<div class="ti-content-card">
    <h2>📅 Assessment Timeline</h2>
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px;">
        <div>
            <strong>Start Date:</strong><br>
            <?php echo date('F j, Y g:i A', strtotime($data['assessment']['start_date'])); ?>
        </div>
        <div>
            <strong>End Date:</strong><br>
            <?php echo date('F j, Y g:i A', strtotime($data['assessment']['end_date'])); ?>
        </div>
    </div>
</div>

<!-- Insights -->
<div class="ti-content-card">
    <h2>💡 Key Insights</h2>
    <div style="display: grid; gap: 15px; margin-top: 20px;">
        <?php foreach ($data['insights'] as $insight) : ?>
        <div style="background: #F8F9FA; padding: 20px; border-radius: 8px; border-left: 4px solid <?php 
            echo $insight['type'] === 'positive' ? '#7BC67E' : ($insight['type'] === 'warning' ? '#F5B041' : '#4A90E2'); 
        ?>;">
            <div style="font-size: 32px; margin-bottom: 10px;"><?php echo $insight['icon']; ?></div>
            <h3 style="margin: 0 0 10px 0; font-size: 18px;"><?php echo esc_html($insight['title']); ?></h3>
            <p style="margin: 0; color: #666;"><?php echo esc_html($insight['message']); ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Daily Responses -->
<div class="ti-content-card">
    <h2>📝 Daily Responses</h2>
    <div style="margin-top: 20px;">
        <?php foreach ($data['daily_responses'] as $day) : ?>
        <div class="ti-day-response" style="background: <?php echo $day['is_completed'] ? '#F8F9FA' : '#FEF5E7'; ?>; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid <?php echo $day['is_completed'] ? '#7BC67E' : '#F5B041'; ?>;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0; font-size: 18px;">
                    Day <?php echo $day['day_number']; ?> 
                    <?php if ($day['is_completed']) : ?>
                        <span style="color: #7BC67E;">✓</span>
                    <?php else : ?>
                        <span style="color: #F5B041;">Incomplete</span>
                    <?php endif; ?>
                </h3>
                <?php if ($day['completed_at']) : ?>
                <small style="color: #666;">
                    Completed: <?php echo date('M j, g:i A', strtotime($day['completed_at'])); ?>
                </small>
                <?php endif; ?>
            </div>
            
            <?php if ($day['is_completed']) : ?>
            <div style="margin-bottom: 15px;">
                <strong style="color: #1E3A5F;">Q1: How was your day today?</strong>
                <p style="margin: 8px 0 0 0; color: #333; background: white; padding: 12px; border-radius: 6px;">
                    <?php echo nl2br(esc_html($day['answer_1'])); ?>
                </p>
            </div>
            
            <div style="margin-bottom: 15px;">
                <strong style="color: #1E3A5F;">Q2: Did you complete any important tasks or responsibilities today?</strong>
                <p style="margin: 8px 0 0 0; color: #333; background: white; padding: 12px; border-radius: 6px;">
                    <?php echo nl2br(esc_html($day['answer_2'])); ?>
                </p>
            </div>
            
            <div>
                <strong style="color: #1E3A5F;">Q3: What are you looking forward to tomorrow?</strong>
                <p style="margin: 8px 0 0 0; color: #333; background: white; padding: 12px; border-radius: 6px;">
                    <?php echo nl2br(esc_html($day['answer_3'])); ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Decision Actions -->
<?php if ($applicant->status === 'completed') : ?>
<div class="ti-content-card" style="background: linear-gradient(135deg, rgba(46, 92, 138, 0.05), rgba(74, 144, 226, 0.05));">
    <h2>🎯 Make Your Decision</h2>
    <p style="color: #666; margin-bottom: 20px;">
        Based on the assessment results above, decide whether to approve or decline this applicant.
    </p>
    
    <div class="ti-d-flex ti-gap-1">
        <button class="ti-btn ti-btn-success" id="approve-btn" data-applicant-id="<?php echo $applicant_id; ?>" style="flex: 1;">
            ✅ Approve Applicant
        </button>
        <button class="ti-btn ti-btn-danger" id="decline-btn" data-applicant-id="<?php echo $applicant_id; ?>" style="flex: 1;">
            ❌ Decline Applicant
        </button>
    </div>
</div>
<?php elseif ($applicant->status === 'approved') : ?>
<div class="ti-content-card" style="background: rgba(123, 198, 126, 0.1); border-left: 4px solid #7BC67E;">
    <h3 style="margin: 0 0 10px 0; color: #7BC67E;">✅ Applicant Approved</h3>
    <p style="margin: 0 0 20px 0; color: #666;">
        You have approved this applicant. If this is your final selection, mark them as your tenant.
    </p>
    <?php if (!$applicant->is_selected) : ?>
    <button class="ti-btn ti-btn-success" id="select-tenant-btn" data-applicant-id="<?php echo $applicant_id; ?>">
        🏠 Select as Final Tenant
    </button>
    <?php else : ?>
    <div class="ti-alert ti-alert-success">
        <strong>🎉 This applicant is your selected tenant!</strong>
    </div>
    <?php endif; ?>
</div>
<?php elseif ($applicant->status === 'declined') : ?>
<div class="ti-content-card" style="background: rgba(231, 76, 60, 0.1); border-left: 4px solid #E74C3C;">
    <h3 style="margin: 0; color: #E74C3C;">❌ Applicant Declined</h3>
</div>
<?php endif; ?>

<!-- Report Footer -->
<div class="ti-content-card ti-text-center" style="background: #F8F9FA;">
    <p style="margin: 0; color: #999; font-size: 13px;">
        <strong>Report Generated:</strong> <?php echo date('F j, Y g:i A', strtotime($data['generated_at'])); ?>
    </p>
    <p style="margin: 5px 0 0 0; color: #999; font-size: 12px;">
        © 2025 RTO Funding LLC — Licensed use of Tenant Integrity Systems™<br>
        Confidential Report | For Property Owner Use Only
    </p>
</div>

<?php endif; ?>

<script>
jQuery(document).ready(function($) {
    
    // Approve Applicant
    $('#approve-btn').on('click', function() {
        if (!confirm('Are you sure you want to approve this applicant?')) {
            return;
        }
        
        const applicantId = $(this).data('applicant-id');
        const $btn = $(this);
        
        $btn.prop('disabled', true).text('Approving...');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_approve_applicant',
                applicant_id: applicantId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : null);
                if (response && response.success) {
                    alert('Applicant approved successfully!');
                    location.reload();
                } else {
                    alert(msg || 'Failed to approve');
                    $btn.prop('disabled', false).text('✅ Approve Applicant');
                }
            }
        });
    });
    
    // Decline Applicant
    $('#decline-btn').on('click', function() {
        if (!confirm('Are you sure you want to decline this applicant? This cannot be undone.')) {
            return;
        }
        
        const applicantId = $(this).data('applicant-id');
        const $btn = $(this);
        
        $btn.prop('disabled', true).text('Declining...');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_decline_applicant',
                applicant_id: applicantId,
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : null);
                if (response && response.success) {
                    alert('Applicant declined.');
                    location.reload();
                } else {
                    alert(msg || 'Failed to decline');
                    $btn.prop('disabled', false).text('❌ Decline Applicant');
                }
            }
        });
    });
    
    // Select as Tenant
    $('#select-tenant-btn').on('click', function() {
        if (!confirm('Mark this applicant as your final tenant selection?')) {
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
                    alert('Tenant selected successfully!');
                    location.reload();
                } else {
                    alert(msg || 'Failed to select tenant');
                    $btn.prop('disabled', false).text('🏠 Select as Final Tenant');
                }
            }
        });
    });
    
});
</script>