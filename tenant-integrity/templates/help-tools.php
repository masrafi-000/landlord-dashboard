<?php
/**
 * Help & Tools - Ready-to-Send Messages
 * File: tenant-integrity/templates/help-tools.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
?>

<div class="ti-dashboard-header">
    <h1>🛠️ Help & Tools</h1>
    <p>Ready-to-send message templates and tenant Q&A</p>
</div>

<!-- Quick Copy Messages -->
<div class="ti-content-card">
    <h2>📱 Ready-to-Send Messages</h2>
    <p style="margin-bottom: 20px;">
        Copy these messages and send from your phone <strong>before</strong> the system sends the official link. 
        This increases cooperation and reduces confusion.
    </p>
    
    <div style="display: grid; gap: 25px;">
        
        <!-- For New Applicants -->
        <div style="background: rgba(74, 144, 226, 0.05); padding: 25px; border-radius: 10px; border-left: 4px solid #2E5C8A;">
            <h3 style="margin: 0 0 15px 0; color: #1E3A5F;">
                🆕 For New Applicants (Before Sending Assessment Link)
            </h3>
            
            <!-- Message 1 -->
            <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <strong style="color: #2E5C8A;">Message 1: Initial Explanation</strong>
                    <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="applicant-message-1">
                        📋 Copy Message
                    </button>
                </div>
                <p style="margin: 5px 0 10px 0; font-size: 13px; color: #666; font-style: italic;">
                    Send this after they say "I want to apply" but before you send the official link
                </p>
                <div class="message-content" id="applicant-message-1" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-family: monospace; font-size: 14px; line-height: 1.6;">
Thanks for your interest in the property.
Before we move forward, I use a short 7-day check-in called the Integrity Assessment™.
It's not a background check — it simply shows how someone handles small daily tasks.
It's quick (2-3 minutes per day) and helps both of us feel confident moving forward.
I'll send you the official link shortly.
                </div>
            </div>
            
            <!-- Message 2 -->
            <div style="background: white; padding: 20px; border-radius: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <strong style="color: #2E5C8A;">Message 2: Preparing for System SMS</strong>
                    <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="applicant-message-2">
                        📋 Copy Message
                    </button>
                </div>
                <p style="margin: 5px 0 10px 0; font-size: 13px; color: #666; font-style: italic;">
                    Send this right before you press "Invite Applicant" in the dashboard
                </p>
                <div class="message-content" id="applicant-message-2" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-family: monospace; font-size: 14px; line-height: 1.6;">
You'll soon receive a text message with your 7-day Integrity Assessment link.
Just follow the instructions each day — it's simple and only a few minutes daily.
                </div>
            </div>
        </div>
        
        <!-- For Existing Tenants -->
        <div style="background: rgba(123, 198, 126, 0.05); padding: 25px; border-radius: 10px; border-left: 4px solid #7BC67E;">
            <h3 style="margin: 0 0 15px 0; color: #1E3A5F;">
                🏠 For Existing Tenants (Before Activating Shield)
            </h3>
            
            <!-- Message 1 -->
            <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <strong style="color: #7BC67E;">Message 1: Intro to Integrity Shield™</strong>
                    <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="tenant-message-1">
                        📋 Copy Message
                    </button>
                </div>
                <p style="margin: 5px 0 10px 0; font-size: 13px; color: #666; font-style: italic;">
                    Send one day before activating the Monthly Integrity Shield™
                </p>
                <div class="message-content" id="tenant-message-1" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-family: monospace; font-size: 14px; line-height: 1.6;">
Hi, starting this month, I'm using a tenant-support system called the Monthly Integrity Shield™.
It helps keep communication clear, prevents issues from escalating, and documents everything for both sides.

Each month you'll complete a short 7-day check-in — only 2-3 minutes a day — and when you participate, you automatically qualify for a $50 rent discount for that month.

I'll activate it soon so you can receive your first link.
                </div>
            </div>
            
            <!-- Message 2 -->
            <div style="background: white; padding: 20px; border-radius: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <strong style="color: #7BC67E;">Message 2: Before Activating Shield</strong>
                    <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="tenant-message-2">
                        📋 Copy Message
                    </button>
                </div>
                <p style="margin: 5px 0 10px 0; font-size: 13px; color: #666; font-style: italic;">
                    Send right before activating in the system
                </p>
                <div class="message-content" id="tenant-message-2" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-family: monospace; font-size: 14px; line-height: 1.6;">
You'll soon receive your first Monthly Integrity Shield™ link by text.
It's a short 7-day check-in — only 2-3 minutes each day.

When you complete the check-ins for the month, you automatically qualify for a $50 rent discount for that month.

Thanks for participating — it helps both of us stay aligned and avoid future issues.
                </div>
            </div>
        </div>
        
    </div>
</div>

<!-- Tenant Questions & Answers -->
<div class="ti-content-card">
    <h2>❓ Tenant Questions & Answers</h2>
    <p style="margin-bottom: 20px;">
        Common questions tenants ask — with ready-made replies you can copy & paste
    </p>
    
    <div style="display: grid; gap: 20px;">
        
        <!-- Q1 -->
        <div style="background: white; border: 2px solid #E0E6ED; border-radius: 10px; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                <h3 style="margin: 0; font-size: 16px; color: #1E3A5F;">
                    Q: Why do I need to do this?
                </h3>
                <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="qa-1">
                    📋 Copy Answer
                </button>
            </div>
            <div class="message-content" id="qa-1" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-size: 14px; line-height: 1.6;">
It helps both of us stay aligned and avoid issues later.
It's simple, takes only 2-3 minutes a day, and once you participate you automatically receive the $50 rent discount for the month.
            </div>
        </div>
        
        <!-- Q2 -->
        <div style="background: white; border: 2px solid #E0E6ED; border-radius: 10px; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                <h3 style="margin: 0; font-size: 16px; color: #1E3A5F;">
                    Q: Is this a background check or related to my credit?
                </h3>
                <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="qa-2">
                    📋 Copy Answer
                </button>
            </div>
            <div class="message-content" id="qa-2" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-size: 14px; line-height: 1.6;">
No, it's not a background check and it has nothing to do with credit.
It simply shows how someone handles small daily tasks.
It isn't reported anywhere and does not affect your credit score.
            </div>
        </div>
        
        <!-- Q3 -->
        <div style="background: white; border: 2px solid #E0E6ED; border-radius: 10px; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                <h3 style="margin: 0; font-size: 16px; color: #1E3A5F;">
                    Q: Who runs this system? It looks unfamiliar.
                </h3>
                <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="qa-3">
                    📋 Copy Answer
                </button>
            </div>
            <div class="message-content" id="qa-3" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-size: 14px; line-height: 1.6;">
It's a private support system landlords use to keep communication clear, prevent problems from escalating, and make everything more organized.
You'll just get short daily check-ins — nothing complicated.
            </div>
        </div>
        
        <!-- Q4 -->
        <div style="background: white; border: 2px solid #E0E6ED; border-radius: 10px; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                <h3 style="margin: 0; font-size: 16px; color: #1E3A5F;">
                    Q: What happens if I miss a day?
                </h3>
                <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="qa-4">
                    📋 Copy Answer
                </button>
            </div>
            <div class="message-content" id="qa-4" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-size: 14px; line-height: 1.6;">
You'll get a reminder, and you can still complete the next days normally.
Just try to stay consistent — that's what qualifies you for the $50 discount for the month.
            </div>
        </div>
        
        <!-- Q5 -->
        <div style="background: white; border: 2px solid #E0E6ED; border-radius: 10px; padding: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                <h3 style="margin: 0; font-size: 16px; color: #1E3A5F;">
                    Q: Who do I contact if something isn't working?
                </h3>
                <button class="ti-btn ti-btn-sm ti-btn-outline copy-message-btn" data-message="qa-5">
                    📋 Copy Answer
                </button>
            </div>
            <div class="message-content" id="qa-5" style="background: #F8F9FA; padding: 15px; border-radius: 6px; font-size: 14px; line-height: 1.6;">
Let me know and I'll check it for you.
Usually it's just refreshing the page or tapping the link again — the system is simple and works on any phone.
            </div>
        </div>
        
    </div>
</div>

<!-- Best Practices -->
<div class="ti-content-card" style="background: linear-gradient(135deg, rgba(123, 198, 126, 0.1), rgba(255, 255, 255, 0.95));">
    <h2>💡 Best Practices</h2>
    <div style="display: grid; gap: 15px; margin-top: 20px;">
        <div style="display: flex; gap: 15px;">
            <div style="font-size: 32px;">✅</div>
            <div>
                <strong>Always notify from YOUR phone first</strong>
                <p style="margin: 5px 0 0 0; color: #666;">Tenants recognize your number and are more likely to cooperate</p>
            </div>
        </div>
        <div style="display: flex; gap: 15px;">
            <div style="font-size: 32px;">✅</div>
            <div>
                <strong>Send messages 1-2 hours before the system link</strong>
                <p style="margin: 5px 0 0 0; color: #666;">This gives them time to expect and prepare for the official notification</p>
            </div>
        </div>
        <div style="display: flex; gap: 15px;">
            <div style="font-size: 32px;">✅</div>
            <div>
                <strong>Emphasize the $50 discount benefit</strong>
                <p style="margin: 5px 0 0 0; color: #666;">This increases participation rates significantly</p>
            </div>
        </div>
        <div style="display: flex; gap: 15px;">
            <div style="font-size: 32px;">✅</div>
            <div>
                <strong>Keep communication friendly and clear</strong>
                <p style="margin: 5px 0 0 0; color: #666;">Avoid technical jargon; explain it as a simple daily check-in</p>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Copy Message to Clipboard
    $('.copy-message-btn').on('click', function() {
        const messageId = $(this).data('message');
        const messageText = $('#' + messageId).text().trim();
        const $btn = $(this);
        
        // Create temporary textarea
        const $temp = $('<textarea>');
        $('body').append($temp);
        $temp.val(messageText).select();
        document.execCommand('copy');
        $temp.remove();
        
        // Show feedback
        const originalText = $btn.text();
        $btn.text('✓ Copied!').css('background', '#7BC67E').css('color', 'white');
        
        setTimeout(function() {
            $btn.text(originalText).css('background', '').css('color', '');
        }, 2000);
    });
    
});
</script>