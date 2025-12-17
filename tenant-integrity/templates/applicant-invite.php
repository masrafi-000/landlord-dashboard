<?php
/**
 * Applicant Invitation Form
 * File: tenant-integrity/templates/applicant-invite.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$property_id = isset($_GET['property_id']) ? intval($_GET['property_id']) : 0;

$property_manager = new TI_Property_Manager();

// Get properties for dropdown
$properties = $property_manager->get_properties($landlord_id);

// If property_id provided, get that property
$selected_property = null;
if ($property_id > 0) {
    $selected_property = $property_manager->get_property($property_id);
    
    // Verify ownership
    if (!$selected_property || $selected_property->landlord_id != $landlord_id) {
        $selected_property = null;
        $property_id = 0;
    }
}
?>

<div class="ti-dashboard-header">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h1>📧 Invite Applicant</h1>
            <p>Send a 7-day Integrity Assessment™ to a potential tenant</p>
        </div>
        <div>
            <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-outline">
                ← Back to Properties
            </a>
        </div>
    </div>
</div>

<!-- Banner: Notify Before Sending -->
<div class="ti-alert ti-alert-info">
    <h3 style="margin: 0 0 10px 0;">📱 Important: Notify Your Applicant First</h3>
    <p style="margin: 0 0 10px 0;">
        To get the best results, notify your applicant <strong>from your own phone</strong> before we send the official automated link.
    </p>
    <p style="margin: 0;">
        Tenants recognize your number, so sending a personal message first:
    </p>
    <ul style="margin: 10px 0 10px 20px;">
        <li>Reduces confusion</li>
        <li>Increases cooperation</li>
        <li>Makes them expect the Integrity link</li>
    </ul>
    <p style="margin: 10px 0 0 0;">
        👉 You can copy ready-made messages here: 
        <a href="<?php echo ti_get_dashboard_url('help-tools'); ?>" target="_blank" style="font-weight: 600;">
            Help & Tools → Ready-to-Send Messages
        </a>
    </p>
</div>

<?php if (empty($properties)) : ?>
    <!-- No Properties Warning -->
    <div class="ti-content-card">
        <div class="ti-empty-state">
            <div class="ti-empty-state-icon">🏠</div>
            <h3>No Properties Available</h3>
            <p>You need to add a property before inviting applicants.</p>
            <a href="<?php echo ti_get_dashboard_url('property-add'); ?>" class="ti-btn ti-btn-primary">
                ➕ Add Your First Property
            </a>
        </div>
    </div>
<?php else : ?>

<!-- Invitation Form -->
<div class="ti-content-card" style="max-width: 700px; margin: 20px auto;">
    
    <h2>Applicant Information</h2>
    
    <form id="ti-invite-applicant-form">
        
        <!-- Property Selection -->
        <div class="ti-form-group">
            <label class="ti-form-label">
                Select Property <span class="required">*</span>
            </label>
            <select name="property_id" id="property-select" class="ti-form-select" required>
                <option value="">Choose a property...</option>
                <?php foreach ($properties as $property) : ?>
                    <option value="<?php echo esc_attr($property->id); ?>" 
                            <?php selected($property->id, $property_id); ?>>
                        <?php echo esc_html($property->street_address); ?>
                        <?php if ($property->unit_apt) : ?>
                            - Unit <?php echo esc_html($property->unit_apt); ?>
                        <?php endif; ?>
                        (<?php echo esc_html($property->city); ?>, <?php echo esc_html($property->state); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="ti-form-helper">Select the property this applicant is interested in</p>
        </div>
        
        <!-- Applicant Full Name -->
        <div class="ti-form-group">
            <label class="ti-form-label">
                Applicant Full Name <span class="required">*</span>
            </label>
            <input type="text" 
                   name="full_name" 
                   class="ti-form-input" 
                   placeholder="John Doe"
                   required>
            <p class="ti-form-helper">Enter applicant's first and last name</p>
        </div>
        
        <!-- Applicant Mobile Number -->
        <div class="ti-form-group">
            <label class="ti-form-label">
                Applicant Mobile Number <span class="required">*</span>
            </label>
            <div style="display:flex; gap:8px; align-items: center;">
                <input type="tel" 
                       name="mobile_number" 
                       class="ti-form-input" 
                       placeholder="(555) 123-4567"
                       required style="flex:1;">
                <button type="button" id="ti-send-preview" class="ti-btn ti-btn-outline" style="white-space:nowrap;">Send Preview SMS</button>
            </div>
            <p class="ti-form-helper">Mobile number to receive assessment link via SMS</p>
        </div>
        
        <!-- Applicant Email (Optional) -->
        <div class="ti-form-group">
            <label class="ti-form-label">
                Applicant Email (optional)
            </label>
            <input type="email" 
                   name="email" 
                   class="ti-form-input" 
                   placeholder="john@example.com">
            <p class="ti-form-helper">Optional: Email address for assessment link backup</p>
        </div>
        
        <!-- Confirmation Checkbox -->
        <div class="ti-form-group">
            <div class="ti-form-checkbox">
                <input type="checkbox" name="confirm_notified" id="confirm-notified" required>
                <label for="confirm-notified">
                    I have already notified this applicant from my phone about the Integrity Assessment™, 
                    or I will do so before they receive the automated link.
                </label>
            </div>
        </div>
        
        <div id="ti-message-container"></div>
        
        <!-- Action Buttons -->
        <div class="ti-d-flex ti-gap-1 ti-mt-3">
            <button type="submit" id="ti-submit-btn" class="ti-btn ti-btn-primary" style="flex: 1;">
                📧 Send Invitation & Start Assessment
            </button>
            <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-secondary">
                Cancel
            </a>
        </div>
        
        <input type="hidden" name="action" value="ti_invite_applicant">
        <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ti_ajax_nonce'); ?>">
    </form>
    
</div>

<!-- What Happens Next -->
<div class="ti-content-card" style="max-width: 700px; margin: 20px auto; background: linear-gradient(135deg, rgba(46, 92, 138, 0.05), rgba(74, 144, 226, 0.05));">
    <h3>📋 What Happens Next?</h3>
    <ol style="margin: 15px 0 0 20px; line-height: 1.8;">
        <li><strong>Applicant receives SMS</strong> with unique assessment link</li>
        <li><strong>7-day assessment starts</strong> - Daily 2-3 minute check-ins</li>
        <li><strong>You'll see progress</strong> in real-time on your dashboard</li>
        <li><strong>After 7 days</strong> - Complete integrity report generated</li>
        <li><strong>You review & decide</strong> - Approve or decline the applicant</li>
    </ol>
</div>

<!-- SMS Preview -->
<div class="ti-content-card" style="max-width: 700px; margin: 20px auto; background: #F8F9FA;">
    <h3>📱 SMS Preview</h3>
    <p style="color: #666; margin-bottom: 15px;">This is what the applicant will receive:</p>
    <div style="background: white; border: 2px solid #E0E6ED; border-radius: 12px; padding: 20px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
        <p style="margin: 0 0 15px 0; color: #333;">
            <strong>Tenant Integrity Systems™</strong>
        </p>
        <p style="margin: 0 0 15px 0; color: #333;">
            Hi <strong>[Applicant Name]</strong>, your landlord has invited you to complete a 7-day Integrity Assessment for the property at <strong>[Property Address]</strong>.
        </p>
        <p style="margin: 0 0 15px 0; color: #333;">
            This takes only 2-3 minutes per day and helps both you and your landlord feel confident moving forward.
        </p>
        <p style="margin: 0 0 15px 0;">
            <a href="#" style="display: inline-block; padding: 12px 20px; background: #2E5C8A; color: white; text-decoration: none; border-radius: 6px; font-weight: 600;">
                Start Assessment
            </a>
        </p>
        <p style="margin: 0; font-size: 12px; color: #999;">
            Link expires in 8 days
        </p>
    </div>
</div>

<?php endif; ?>

<script>
jQuery(document).ready(function($) {
    
    // Form Submit
    $('#ti-invite-applicant-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $('#ti-submit-btn');
        const $messageContainer = $('#ti-message-container');
        
        // Validate phone number (accept E.164-ish numbers; for US, 10 digits is standard)
        const phone = $('input[name="mobile_number"]').val().replace(/\D/g, '');
        if (phone.length < 7 || phone.length > 15) {
            $messageContainer.html('<div class="ti-alert ti-alert-error">Please enter a valid phone number (include country code for non-US numbers).</div>');
            return;
        }
        
        // Check confirmation
        if (!$('#confirm-notified').is(':checked')) {
            $messageContainer.html('<div class="ti-alert ti-alert-error">Please confirm you have notified the applicant</div>');
            return;
        }
        
        // Disable submit
        $submitBtn.prop('disabled', true).html('Sending Invitation... <span class="ti-spinner"></span>');
        $messageContainer.html('');
        
        // Submit via AJAX
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: $form.serialize(),
            success: function(response) {
                // Support both response.message and response.data.message
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : null);
                var assessment_link = (response && response.data && response.data.assessment_link) ? response.data.assessment_link : (response && response.assessment_link ? response.assessment_link : null);

                if (response && response.success) {
                    $messageContainer.html('<div class="ti-alert ti-alert-success">' + (msg || 'Invitation sent successfully') + '</div>');
                    
                    // Show success details
                    if (assessment_link) {
                        $messageContainer.append(
                            '<div class="ti-alert ti-alert-info ti-mt-1">' +
                            '<strong>Assessment Link (for testing):</strong><br>' +
                            '<input type="text" value="' + assessment_link + '" class="ti-form-input" readonly onclick="this.select()">' +
                            '</div>'
                        );
                    }
                    
                    // Redirect after 3 seconds
                    setTimeout(function() {
                        window.location.href = '<?php echo ti_get_dashboard_url('assessments'); ?>';
                    }, 3000);
                    
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to send invitation');
                    $messageContainer.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                    $submitBtn.prop('disabled', false).html('📧 Send Invitation & Start Assessment');
                }
            },
            error: function() {
                $messageContainer.html('<div class="ti-alert ti-alert-error">Something went wrong. Please try again.</div>');
                $submitBtn.prop('disabled', false).html('📧 Send Invitation & Start Assessment');
            }
        });
    });
    
    // Send Preview SMS
    $('#ti-send-preview').on('click', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const $messageContainer = $('#ti-message-container');
        const phone = $('input[name="mobile_number"]').val().replace(/\D/g, '');
        const name = $('input[name="full_name"]').val();
        const property_id = $('#property-select').val();
        const nonce = $('input[name="nonce"]').val();

        if (phone.length < 7 || phone.length > 15) {
            $messageContainer.html('<div class="ti-alert ti-alert-error">Please enter a valid phone number (include country code for non-US numbers).</div>');
            return;
        }

        if (!property_id) {
            $messageContainer.html('<div class="ti-alert ti-alert-error">Please select a property to send preview to.</div>');
            return;
        }

        $btn.prop('disabled', true).text('Sending...');
        $messageContainer.html('');

        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_send_preview_sms',
                mobile_number: phone,
                full_name: name,
                property_id: property_id,
                nonce: nonce
            },
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : null);
                if (response && response.success) {
                    $messageContainer.html('<div class="ti-alert ti-alert-success">' + (msg || 'Preview SMS sent') + '</div>');
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to send preview');
                    $messageContainer.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                }
            },
            error: function() {
                $messageContainer.html('<div class="ti-alert ti-alert-error">Something went wrong sending preview.</div>');
            },
            complete: function() {
                $btn.prop('disabled', false).text('Send Preview SMS');
            }
        });
    });
    
});
</script>