<?php
/**
 * Add Property Form
 * File: tenant-integrity/templates/property-add.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$property_count = ti_get_landlord_property_count($landlord_id);
$membership_manager = new TI_Membership_Manager();
$membership = $membership_manager->get_summary($landlord_id);

// Check if can add property
$can_add = $membership_manager->can_add_property($landlord_id);
$is_first_property = ($property_count === 0);
?>

<div class="ti-dashboard-header">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h1>➕ Add New Property</h1>
            <p>Add a property to start managing tenant integrity</p>
        </div>
        <div>
            <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-outline">
                ← Back to Properties
            </a>
        </div>
    </div>
</div>

<div class="ti-content-card" style="max-width: 700px; margin: 0 auto;">
    
    <?php if (!$can_add && !$is_first_property) : ?>
        <!-- Need to Buy Additional Slot -->
        <div class="ti-alert ti-alert-warning">
            <h3 style="margin: 0 0 10px 0;">⚠ Additional Property Slot Required</h3>
            <p style="margin: 0 0 15px 0;">
                Your current plan includes <?php echo esc_html($membership['membership']->property_count); ?> property.
                You are currently using all available slots.
            </p>
            <p style="margin: 0;">
                <strong>To add more properties:</strong><br>
                Purchase an additional property slot for $<?php echo number_format($membership_manager->get_additional_property_cost(), 2); ?>/month
            </p>
        </div>
        
        <div class="ti-text-center ti-mt-3">
            <button id="ti-buy-property-slot" class="ti-btn ti-btn-primary" style="font-size: 18px; padding: 16px 32px;">
                💳 Buy Additional Property Slot - $<?php echo number_format($membership_manager->get_additional_property_cost(), 2); ?>/mo
            </button>
        </div>
        
        <div class="ti-alert ti-alert-info ti-mt-2">
            <strong>What's Included:</strong>
            <ul style="margin: 10px 0 0 20px;">
                <li>Add one more property to your account</li>
                <li>Full Integrity Assessment™ system</li>
                <li>Monthly Integrity Shield™ tracking</li>
                <li>All reporting features</li>
            </ul>
        </div>
        
    <?php else : ?>
        
        <!-- Membership Logic Banner -->
        <?php if ($is_first_property) : ?>
        <div class="ti-alert ti-alert-success">
            <strong>✔ This property is included in your membership.</strong><br>
            No additional payment required.
        </div>
        <?php endif; ?>
        
        <!-- Add Property Form -->
        <form id="ti-add-property-form" class="ti-mt-2">
            <div class="ti-form-group">
                <label class="ti-form-label">
                    Street Address <span class="required">*</span>
                </label>
                <input type="text" 
                       name="street_address" 
                       class="ti-form-input" 
                       placeholder="123 Main Street"
                       required>
                <p class="ti-form-helper">Enter full street address</p>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    City <span class="required">*</span>
                </label>
                <input type="text" 
                       name="city" 
                       class="ti-form-input" 
                       placeholder="Columbus"
                       required>
                <p class="ti-form-helper">Enter city name</p>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    State <span class="required">*</span>
                </label>
                <select name="state" class="ti-form-select" required>
                    <option value="">Select State</option>
                    <?php foreach (ti_get_state_options() as $code => $name) : ?>
                        <option value="<?php echo esc_attr($code); ?>"><?php echo esc_html($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    ZIP Code <span class="required">*</span>
                </label>
                <input type="text" 
                       name="zip_code" 
                       class="ti-form-input" 
                       placeholder="43201"
                       maxlength="10"
                       required>
                <p class="ti-form-helper">Enter ZIP code</p>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    Unit / Apt (optional)
                </label>
                <input type="text" 
                       name="unit_apt" 
                       class="ti-form-input" 
                       placeholder="Apt 2B">
                <p class="ti-form-helper">If applicable</p>
            </div>
            
            <div id="ti-message-container"></div>
            
            <div class="ti-d-flex ti-gap-1 ti-mt-3">
                <button type="submit" id="ti-submit-btn" class="ti-btn ti-btn-primary" style="flex: 1;">
                    ➕ Add Property
                </button>
                <a href="<?php echo ti_get_dashboard_url('properties'); ?>" class="ti-btn ti-btn-secondary">
                    Cancel
                </a>
            </div>
            
            <input type="hidden" name="action" value="ti_add_property">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ti_ajax_nonce'); ?>">
        </form>
        
    <?php endif; ?>
    
</div>

<!-- Legal Footer -->
<div class="ti-content-card ti-text-center ti-mt-2" style="max-width: 700px; margin: 20px auto 0; background: #F8F9FA;">
    <p style="margin: 0; color: #666; font-size: 13px;">
        <strong>Licensed use of Tenant Integrity Systems™</strong><br>
        Each property requires its own active membership slot.
    </p>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Add Property Form Submit
    $('#ti-add-property-form').on('submit', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $('#ti-submit-btn');
        const $messageContainer = $('#ti-message-container');
        
        $submitBtn.prop('disabled', true).text('Adding Property...');
        $messageContainer.html('');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: $form.serialize(),
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Property added successfully.');
                if (response && response.success) {
                    $messageContainer.html('<div class="ti-alert ti-alert-success">' + msg + '</div>');
                    
                    // Redirect to properties list
                    setTimeout(function() {
                        window.location.href = '<?php echo ti_get_dashboard_url('properties'); ?>';
                    }, 1500);
                    
                } else if ((response && response.data && response.data.require_payment) || (response && response.require_payment)) {
                    // Need to buy additional property slot
                    var warnMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Payment required');
                    $messageContainer.html('<div class="ti-alert ti-alert-warning">' + warnMsg + '</div>');
                    $submitBtn.prop('disabled', false).text('➕ Add Property');
                    
                    // Show payment option
                    setTimeout(function() {
                        if (confirm('You need to purchase an additional property slot. Would you like to proceed?')) {
                            $('#ti-buy-property-slot').click();
                        }
                    }, 500);
                    
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to add property');
                    $messageContainer.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                    $submitBtn.prop('disabled', false).text('➕ Add Property');
                }
            },
            error: function() {
                $messageContainer.html('<div class="ti-alert ti-alert-error">Something went wrong. Please try again.</div>');
                $submitBtn.prop('disabled', false).text('➕ Add Property');
            }
        });
    });
    
    // Buy Additional Property Slot
    $('#ti-buy-property-slot').on('click', function() {
        const $btn = $(this);
        $btn.prop('disabled', true).text('Processing...');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            data: {
                action: 'ti_create_property_slot_checkout',
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                var checkoutUrl = (response && response.data && response.data.checkout_url) ? response.data.checkout_url : (response && response.checkout_url ? response.checkout_url : null);
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to create checkout session');
                if (response && response.success && checkoutUrl) {
                    window.location.href = checkoutUrl;
                } else {
                    alert(msg || 'Failed to create checkout session');
                    $btn.prop('disabled', false).text('💳 Buy Additional Property Slot - $<?php echo number_format($membership_manager->get_additional_property_cost(), 2); ?>/mo');
                }
            },
            error: function() {
                alert('Failed to process request. Please try again.');
                $btn.prop('disabled', false).text('💳 Buy Additional Property Slot - $<?php echo number_format($membership_manager->get_additional_property_cost(), 2); ?>/mo');
            }
        });
    });
    
});
</script>