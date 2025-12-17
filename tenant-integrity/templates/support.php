<?php
/**
 * Support Page
 * File: tenant-integrity/templates/support.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$current_user = wp_get_current_user();
?>

<div class="ti-dashboard-header">
    <h1>❓ Support & Help Center</h1>
    <p>Get help with Tenant Integrity Systems™</p>
</div>

<!-- Contact Support -->
<div class="ti-content-card">
    <h2>📧 Contact Support</h2>
    <p style="margin-bottom: 20px;">Have a question? Need help? Send us a message and we'll get back to you within 24 hours.</p>
    
    <form id="ti-support-form" style="max-width: 700px;">
        <div class="ti-form-group">
            <label class="ti-form-label">Your Name</label>
            <input type="text" name="name" class="ti-form-input" 
                   value="<?php echo esc_attr($current_user->display_name); ?>" required>
        </div>
        
        <div class="ti-form-group">
            <label class="ti-form-label">Your Email</label>
            <input type="email" name="email" class="ti-form-input" 
                   value="<?php echo esc_attr($current_user->user_email); ?>" required>
        </div>
        
        <div class="ti-form-group">
            <label class="ti-form-label">Subject</label>
            <select name="subject" class="ti-form-select" required>
                <option value="">Select a topic...</option>
                <option value="technical">Technical Issue</option>
                <option value="billing">Billing Question</option>
                <option value="assessment">Assessment Help</option>
                <option value="property">Property Management</option>
                <option value="feature">Feature Request</option>
                <option value="other">Other</option>
            </select>
        </div>
        
        <div class="ti-form-group">
            <label class="ti-form-label">Message</label>
            <textarea name="message" class="ti-form-textarea" rows="6" 
                      placeholder="Describe your issue or question in detail..." required></textarea>
        </div>
        
        <div id="support-message"></div>
        
        <button type="submit" class="ti-btn ti-btn-primary" id="submit-support-btn">
            📤 Send Message
        </button>
    </form>
</div>

<!-- Quick Help -->
<div class="ti-content-card" style="background: linear-gradient(135deg, rgba(74, 144, 226, 0.1), rgba(255, 255, 255, 0.95));">
    <h2>⚡ Quick Help</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 20px;">
        
        <a href="<?php echo ti_get_dashboard_url('help-tools'); ?>" style="text-decoration: none;">
            <div style="background: white; padding: 25px; border-radius: 10px; border: 2px solid #E0E6ED; transition: all 0.3s ease;">
                <div style="font-size: 48px; margin-bottom: 15px;">📱</div>
                <h3 style="margin: 0 0 10px 0; color: #1E3A5F;">Message Templates</h3>
                <p style="margin: 0; color: #666; font-size: 14px;">
                    Ready-to-send messages for applicants and tenants
                </p>
            </div>
        </a>
        
        <a href="<?php echo ti_get_dashboard_url('properties'); ?>" style="text-decoration: none;">
            <div style="background: white; padding: 25px; border-radius: 10px; border: 2px solid #E0E6ED; transition: all 0.3s ease;">
                <div style="font-size: 48px; margin-bottom: 15px;">🏠</div>
                <h3 style="margin: 0 0 10px 0; color: #1E3A5F;">Property Setup</h3>
                <p style="margin: 0; color: #666; font-size: 14px;">
                    Learn how to add and manage your properties
                </p>
            </div>
        </a>
        
        <a href="<?php echo ti_get_dashboard_url('assessments'); ?>" style="text-decoration: none;">
            <div style="background: white; padding: 25px; border-radius: 10px; border: 2px solid #E0E6ED; transition: all 0.3s ease;">
                <div style="font-size: 48px; margin-bottom: 15px;">📊</div>
                <h3 style="margin: 0 0 10px 0; color: #1E3A5F;">Understanding Reports</h3>
                <p style="margin: 0; color: #666; font-size: 14px;">
                    How to read and interpret integrity reports
                </p>
            </div>
        </a>
        
    </div>
</div>

<!-- FAQ -->
<div class="ti-content-card">
    <h2>❓ Frequently Asked Questions</h2>
    
    <div style="display: grid; gap: 15px; margin-top: 20px;">
        
        <!-- FAQ Item -->
        <div class="faq-item" style="border: 2px solid #E0E6ED; border-radius: 10px; overflow: hidden;">
            <div class="faq-question" style="background: #F8F9FA; padding: 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                <strong style="color: #1E3A5F;">How does the 7-day Integrity Assessment work?</strong>
                <span style="font-size: 24px; color: #2E5C8A;">+</span>
            </div>
            <div class="faq-answer" style="padding: 20px; display: none;">
                <p style="margin: 0; color: #666; line-height: 1.6;">
                    The Integrity Assessment is a 7-day check-in system where applicants answer 3 simple questions each day. 
                    It takes 2-3 minutes per day and helps you see how consistent and reliable they are with small commitments. 
                    After 7 days, you receive a complete integrity report with a score (0-100) and insights.
                </p>
            </div>
        </div>
        
        <div class="faq-item" style="border: 2px solid #E0E6ED; border-radius: 10px; overflow: hidden;">
            <div class="faq-question" style="background: #F8F9FA; padding: 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                <strong style="color: #1E3A5F;">What is the Monthly Integrity Shield?</strong>
                <span style="font-size: 24px; color: #2E5C8A;">+</span>
            </div>
            <div class="faq-answer" style="padding: 20px; display: none;">
                <p style="margin: 0; color: #666; line-height: 1.6;">
                    The Monthly Integrity Shield is for existing tenants. Each month, they complete a 7-day check-in (same as the assessment). 
                    When they complete it, they automatically receive a $50 rent discount for that month. 
                    This helps maintain communication and rewards tenant compliance.
                </p>
            </div>
        </div>
        
        <div class="faq-item" style="border: 2px solid #E0E6ED; border-radius: 10px; overflow: hidden;">
            <div class="faq-question" style="background: #F8F9FA; padding: 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                <strong style="color: #1E3A5F;">How do I invite an applicant?</strong>
                <span style="font-size: 24px; color: #2E5C8A;">+</span>
            </div>
            <div class="faq-answer" style="padding: 20px; display: none;">
                <p style="margin: 0 0 10px 0; color: #666; line-height: 1.6;">
                    <strong>Step 1:</strong> Send a personal text from your phone using the message templates (Help & Tools page)<br>
                    <strong>Step 2:</strong> Go to your property and click "Invite Applicant"<br>
                    <strong>Step 3:</strong> Enter their details and click send<br>
                    <strong>Step 4:</strong> They'll receive an SMS with their unique assessment link
                </p>
            </div>
        </div>
        
        <div class="faq-item" style="border: 2px solid #E0E6ED; border-radius: 10px; overflow: hidden;">
            <div class="faq-question" style="background: #F8F9FA; padding: 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                <strong style="color: #1E3A5F;">What if my applicant doesn't complete the assessment?</strong>
                <span style="font-size: 24px; color: #2E5C8A;">+</span>
            </div>
            <div class="faq-answer" style="padding: 20px; display: none;">
                <p style="margin: 0; color: #666; line-height: 1.6;">
                    If an applicant doesn't complete the assessment within 8 days, they're automatically blocked from continuing. 
                    This is actually valuable information — it shows they can't follow through with simple commitments. 
                    You can then invite other applicants for the property.
                </p>
            </div>
        </div>
        
        <div class="faq-item" style="border: 2px solid #E0E6ED; border-radius: 10px; overflow: hidden;">
            <div class="faq-question" style="background: #F8F9FA; padding: 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                <strong style="color: #1E3A5F;">Can I cancel my subscription anytime?</strong>
                <span style="font-size: 24px; color: #2E5C8A;">+</span>
            </div>
            <div class="faq-answer" style="padding: 20px; display: none;">
                <p style="margin: 0; color: #666; line-height: 1.6;">
                    Yes! You can cancel anytime from the Billing page. Your access continues until the end of your billing period. 
                    Your data is preserved for 90 days, so you can re-subscribe without losing anything.
                </p>
            </div>
        </div>
        
        <div class="faq-item" style="border: 2px solid #E0E6ED; border-radius: 10px; overflow: hidden;">
            <div class="faq-question" style="background: #F8F9FA; padding: 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center;">
                <strong style="color: #1E3A5F;">How do I add more properties?</strong>
                <span style="font-size: 24px; color: #2E5C8A;">+</span>
            </div>
            <div class="faq-answer" style="padding: 20px; display: none;">
                <p style="margin: 0; color: #666; line-height: 1.6;">
                    Your subscription includes a certain number of properties based on your plan (Basic: 1, Pro: 3, Enterprise: Unlimited). 
                    To add more properties beyond your plan, go to Billing → "Add Property Slot" for $29.99/month per additional property.
                </p>
            </div>
        </div>
        
    </div>
</div>

<!-- System Status -->
<div class="ti-content-card" style="background: #F8F9FA;">
    <h2>🟢 System Status</h2>
    <div style="display: flex; align-items: center; gap: 15px; margin-top: 20px;">
        <div style="width: 12px; height: 12px; background: #7BC67E; border-radius: 50%;"></div>
        <div>
            <strong>All Systems Operational</strong>
            <p style="margin: 5px 0 0 0; color: #666; font-size: 14px;">
                Last checked: <?php echo date('F j, Y g:i A'); ?>
            </p>
        </div>
    </div>
</div>

<!-- Contact Information -->
<div class="ti-content-card">
    <h2>📞 Other Ways to Reach Us</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; margin-top: 20px;">
        
        <div>
            <div style="font-size: 32px; margin-bottom: 10px;">📧</div>
            <h3 style="margin: 0 0 5px 0; font-size: 16px;">Email Support</h3>
            <p style="margin: 0; color: #666;">support@tenantintegrity.com</p>
            <p style="margin: 5px 0 0 0; color: #999; font-size: 13px;">Response within 24 hours</p>
        </div>
        
        <div>
            <div style="font-size: 32px; margin-bottom: 10px;">💬</div>
            <h3 style="margin: 0 0 5px 0; font-size: 16px;">Live Chat</h3>
            <p style="margin: 0; color: #666;">Available Mon-Fri 9am-5pm EST</p>
            <button class="ti-btn ti-btn-sm ti-btn-outline" style="margin-top: 10px;">
                Start Chat
            </button>
        </div>
        
        <div>
            <div style="font-size: 32px; margin-bottom: 10px;">📱</div>
            <h3 style="margin: 0 0 5px 0; font-size: 16px;">Phone Support</h3>
            <p style="margin: 0; color: #666;">1-800-XXX-XXXX</p>
            <p style="margin: 5px 0 0 0; color: #999; font-size: 13px;">Enterprise plan only</p>
        </div>
        
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Submit Support Form
    $('#ti-support-form').on('submit', function(e) {
        e.preventDefault();
        
        const $btn = $('#submit-support-btn');
        const $msg = $('#support-message');
        
        $btn.prop('disabled', true).text('Sending...');
        $msg.html('');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=ti_submit_support&nonce=<?php echo wp_create_nonce('ti_ajax_nonce'); ?>',
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Message sent.');
                if (response && response.success) {
                    $msg.html('<div class="ti-alert ti-alert-success">' + msg + '</div>');
                    $('#ti-support-form')[0].reset();
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to send message');
                    $msg.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                }
                $btn.prop('disabled', false).text('📤 Send Message');
            }
        });
    });
    
    // FAQ Toggle
    $('.faq-question').on('click', function() {
        const $answer = $(this).next('.faq-answer');
        const $icon = $(this).find('span');
        
        // Close all others
        $('.faq-answer').not($answer).slideUp();
        $('.faq-question span').not($icon).text('+');
        
        // Toggle this one
        $answer.slideToggle();
        $icon.text($icon.text() === '+' ? '−' : '+');
    });
    
});
</script>

<style>
.faq-item:hover .faq-question {
    background: #E8F4F8;
}
</style>