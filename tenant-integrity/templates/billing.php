<?php
/**
 * Billing & Subscription Management
 * File: tenant-integrity/templates/billing.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$membership_manager = new TI_Membership_Manager();
$membership = $membership_manager->get_membership($landlord_id);
$summary = $membership_manager->get_summary($landlord_id);
?>

<div class="ti-dashboard-header">
    <div class="ti-d-flex ti-justify-between ti-align-center">
        <div>
            <h1>💳 Billing & Subscription</h1>
            <p>Manage your subscription and payment methods</p>
        </div>
    </div>
</div>

<?php if ($membership) : ?>

<!-- Current Subscription -->
<div class="ti-content-card">
    <h2>📦 Current Subscription</h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; margin-top: 20px;">
        
        <!-- Plan Details -->
        <div>
            <h3 style="margin: 0 0 15px 0; font-size: 18px; color: #1E3A5F;">Plan Details</h3>
            <div style="background: #F8F9FA; padding: 20px; border-radius: 8px;">
                <p style="margin: 0 0 10px 0;">
                    <strong>Plan Type:</strong> 
                    <span style="text-transform: capitalize; color: #2E5C8A; font-size: 18px;">
                        <?php echo esc_html($membership->plan_type); ?>
                    </span>
                </p>
                <p style="margin: 0 0 10px 0;">
                    <strong>Status:</strong> 
                    <?php echo $summary['status_badge']; ?>
                </p>
                <p style="margin: 0 0 10px 0;">
                    <strong>Billing Cycle:</strong> 
                    <?php echo ucfirst($membership->billing_cycle); ?>
                </p>
                <p style="margin: 0;">
                    <strong>Amount:</strong> 
                    <span style="font-size: 24px; color: #2E5C8A; font-weight: 700;">
                        <?php echo ti_format_currency($membership->total_amount); ?>
                    </span>
                    /month
                </p>
            </div>
        </div>
        
        <!-- Properties -->
        <div>
            <h3 style="margin: 0 0 15px 0; font-size: 18px; color: #1E3A5F;">Properties</h3>
            <div style="background: #F8F9FA; padding: 20px; border-radius: 8px;">
                <p style="margin: 0 0 10px 0;">
                    <strong>Properties Included:</strong> 
                    <span style="font-size: 24px; color: #2E5C8A; font-weight: 700;">
                        <?php echo $membership->property_count; ?>
                    </span>
                </p>
                <p style="margin: 0 0 10px 0;">
                    <strong>Currently Using:</strong> 
                    <?php echo $summary['current_properties']; ?>
                </p>
                <p style="margin: 0;">
                    <strong>Available Slots:</strong> 
                    <?php echo $summary['available_slots']; ?>
                </p>
            </div>
        </div>
        
        <!-- Next Billing -->
        <div>
            <h3 style="margin: 0 0 15px 0; font-size: 18px; color: #1E3A5F;">Next Billing</h3>
            <div style="background: #F8F9FA; padding: 20px; border-radius: 8px;">
                <?php if ($membership->next_billing_date) : ?>
                    <p style="margin: 0 0 10px 0;">
                        <strong>Date:</strong><br>
                        <?php echo date('F j, Y', strtotime($membership->next_billing_date)); ?>
                    </p>
                    <p style="margin: 0;">
                        <strong>Amount Due:</strong><br>
                        <span style="font-size: 24px; color: #2E5C8A; font-weight: 700;">
                            <?php echo ti_format_currency($membership->total_amount); ?>
                        </span>
                    </p>
                <?php else : ?>
                    <p style="margin: 0; color: #666;">No upcoming billing</p>
                <?php endif; ?>
            </div>
        </div>
        
    </div>
</div>

<!-- Quick Actions -->
<div class="ti-content-card">
    <h2>⚡ Quick Actions</h2>
    <div class="ti-d-flex ti-gap-1" style="flex-wrap: wrap; margin-top: 20px;">
        <a href="<?php echo home_url('/subscribe'); ?>" class="ti-btn ti-btn-primary">
            📦 Change Plan
        </a>
        <button class="ti-btn ti-btn-outline" id="add-property-slot-btn">
            ➕ Add Property Slot
        </button>
        <button class="ti-btn ti-btn-secondary" id="update-payment-btn">
            💳 Update Payment Method
        </button>
        <button class="ti-btn ti-btn-danger" id="cancel-subscription-btn">
            ❌ Cancel Subscription
        </button>
    </div>
</div>

<!-- Billing History -->
<div class="ti-content-card">
    <h2>📜 Billing History</h2>
    <p style="margin-bottom: 20px;">View your payment history and download invoices</p>
    
    <div id="billing-history-content">
        <div class="ti-alert ti-alert-info">
            <strong>💡 Billing History</strong><br>
            Your complete billing history is managed through Stripe. 
            <a href="https://billing.stripe.com/p/login/test_XXXXX" target="_blank" style="color: #2E5C8A; font-weight: 600;">
                View Full Billing Portal →
            </a>
        </div>
    </div>
</div>

<?php else : ?>

<!-- No Subscription -->
<div class="ti-content-card">
    <div class="ti-empty-state">
        <div class="ti-empty-state-icon">💳</div>
        <h3>No Active Subscription</h3>
        <p>Subscribe to start managing your properties with Tenant Integrity Systems™</p>
        <a href="<?php echo home_url('/subscribe'); ?>" class="ti-btn ti-btn-primary" style="font-size: 18px; padding: 16px 32px;">
            📦 Choose Your Plan
        </a>
    </div>
</div>

<?php endif; ?>

<!-- FAQ Section -->
<div class="ti-content-card" style="background: #F8F9FA;">
    <h2>❓ Frequently Asked Questions</h2>
    
    <div style="display: grid; gap: 20px; margin-top: 20px;">
        
        <div style="background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #2E5C8A;">
            <h3 style="margin: 0 0 10px 0; font-size: 16px; color: #1E3A5F;">
                How do I cancel my subscription?
            </h3>
            <p style="margin: 0; color: #666; font-size: 14px;">
                Click the "Cancel Subscription" button above. Your access will continue until the end of your billing period. 
                You can re-subscribe anytime without losing your data.
            </p>
        </div>
        
        <div style="background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #2E5C8A;">
            <h3 style="margin: 0 0 10px 0; font-size: 16px; color: #1E3A5F;">
                Can I upgrade or downgrade my plan?
            </h3>
            <p style="margin: 0; color: #666; font-size: 14px;">
                Yes! Click "Change Plan" to upgrade or downgrade. Changes take effect immediately, 
                and you'll be charged/credited the prorated difference.
            </p>
        </div>
        
        <div style="background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #2E5C8A;">
            <h3 style="margin: 0 0 10px 0; font-size: 16px; color: #1E3A5F;">
                How do I add more properties?
            </h3>
            <p style="margin: 0; color: #666; font-size: 14px;">
                Click "Add Property Slot" to purchase additional property slots. 
                Each slot costs $29.99/month and allows you to manage one more property.
            </p>
        </div>
        
        <div style="background: white; padding: 20px; border-radius: 8px; border-left: 4px solid #2E5C8A;">
            <h3 style="margin: 0 0 10px 0; font-size: 16px; color: #1E3A5F;">
                What happens to my data if I cancel?
            </h3>
            <p style="margin: 0; color: #666; font-size: 14px;">
                Your data is preserved for 90 days after cancellation. You can re-subscribe anytime 
                within this period to restore full access. After 90 days, data may be archived.
            </p>
        </div>
        
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Add Property Slot
    $('#add-property-slot-btn').on('click', function() {
        if (!confirm('Add an additional property slot for $29.99/month?')) {
            return;
        }
        
        const $btn = $(this);
        $btn.prop('disabled', true).text('Processing...');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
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
                    $btn.prop('disabled', false).text('➕ Add Property Slot');
                }
            }
        });
    });
    
    // Update Payment Method
    $('#update-payment-btn').on('click', function() {
        alert('Payment method update:\n\nPlease visit your Stripe billing portal to update your payment method.\n\nClick OK to be redirected.');
        // In production, redirect to Stripe customer portal
        // window.location.href = 'stripe_portal_url';
    });
    
    // Cancel Subscription
    $('#cancel-subscription-btn').on('click', function() {
        if (!confirm('Are you sure you want to cancel your subscription?\n\nYour access will continue until the end of your billing period.\nYou can re-subscribe anytime.')) {
            return;
        }
        
        const $btn = $(this);
        $btn.prop('disabled', true).text('Canceling...');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'ti_cancel_subscription',
                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>'
            },
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to cancel subscription');
                if (response && response.success) {
                    alert('Subscription canceled successfully.\n\nYour access will continue until the end of your billing period.');
                    location.reload();
                } else {
                    alert(msg);
                    $btn.prop('disabled', false).text('❌ Cancel Subscription');
                }
            }
        });
    });
    
});
</script>