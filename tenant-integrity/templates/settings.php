<?php
/**
 * Account Settings
 * File: tenant-integrity/templates/settings.php
 */

if (!defined('ABSPATH')) {
    exit;
}

$landlord_id = ti_get_current_landlord_id();
$current_user = wp_get_current_user();
?>

<div class="ti-dashboard-header">
    <h1>⚙️ Account Settings</h1>
    <p>Manage your account preferences and information</p>
</div>

<!-- Profile Information -->
<div class="ti-content-card">
    <h2>👤 Profile Information</h2>
    
    <form id="ti-profile-form" style="max-width: 600px;">
        <div class="ti-form-group">
            <label class="ti-form-label">Full Name</label>
            <input type="text" name="display_name" class="ti-form-input" 
                   value="<?php echo esc_attr($current_user->display_name); ?>" required>
        </div>
        
        <div class="ti-form-group">
            <label class="ti-form-label">Email Address</label>
            <input type="email" name="user_email" class="ti-form-input" 
                   value="<?php echo esc_attr($current_user->user_email); ?>" required>
            <p class="ti-form-helper">This email is used for all system notifications</p>
        </div>
        
        <div class="ti-form-group">
            <label class="ti-form-label">Phone Number</label>
            <input type="tel" name="phone" class="ti-form-input" 
                   value="<?php echo esc_attr(get_user_meta($landlord_id, 'ti_phone', true)); ?>">
        </div>
        
        <div id="profile-message"></div>
        
        <button type="submit" class="ti-btn ti-btn-primary" id="save-profile-btn">
            💾 Save Changes
        </button>
    </form>
</div>

<!-- Change Password -->
<div class="ti-content-card">
    <h2>🔐 Change Password</h2>
    
    <form id="ti-password-form" style="max-width: 600px;">
        <div class="ti-form-group">
            <label class="ti-form-label">Current Password</label>
            <input type="password" name="current_password" class="ti-form-input" required>
        </div>
        
        <div class="ti-form-group">
            <label class="ti-form-label">New Password</label>
            <input type="password" name="new_password" class="ti-form-input" 
                   minlength="8" required>
            <p class="ti-form-helper">Minimum 8 characters</p>
        </div>
        
        <div class="ti-form-group">
            <label class="ti-form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="ti-form-input" 
                   minlength="8" required>
        </div>
        
        <div id="password-message"></div>
        
        <button type="submit" class="ti-btn ti-btn-primary" id="save-password-btn">
            🔐 Update Password
        </button>
    </form>
</div>

<!-- Notification Preferences -->
<div class="ti-content-card">
    <h2>🔔 Notification Preferences</h2>
    
    <form id="ti-notifications-form" style="max-width: 600px;">
        <?php
        $email_notifications = get_user_meta($landlord_id, 'ti_email_notifications', true);
        $sms_notifications = get_user_meta($landlord_id, 'ti_sms_notifications', true);
        
        if ($email_notifications === '') $email_notifications = '1';
        if ($sms_notifications === '') $sms_notifications = '1';
        ?>
        
        <div class="ti-form-group">
            <div class="ti-form-checkbox">
                <input type="checkbox" name="email_notifications" id="email-notifications" 
                       value="1" <?php checked($email_notifications, '1'); ?>>
                <label for="email-notifications">
                    <strong>Email Notifications</strong><br>
                    <span style="color: #666; font-size: 14px;">
                        Receive email notifications for completed assessments, new applicants, and system updates
                    </span>
                </label>
            </div>
        </div>
        
        <div class="ti-form-group">
            <div class="ti-form-checkbox">
                <input type="checkbox" name="sms_notifications" id="sms-notifications" 
                       value="1" <?php checked($sms_notifications, '1'); ?>>
                <label for="sms-notifications">
                    <strong>SMS Notifications</strong><br>
                    <span style="color: #666; font-size: 14px;">
                        Receive text message notifications for urgent updates (assessment completed, tenant issues)
                    </span>
                </label>
            </div>
        </div>
        
        <div class="ti-form-group">
            <div class="ti-form-checkbox">
                <input type="checkbox" name="weekly_reports" id="weekly-reports" 
                       value="1" <?php checked(get_user_meta($landlord_id, 'ti_weekly_reports', true), '1'); ?>>
                <label for="weekly-reports">
                    <strong>Weekly Summary Reports</strong><br>
                    <span style="color: #666; font-size: 14px;">
                        Receive a weekly summary of all property activities and tenant compliance
                    </span>
                </label>
            </div>
        </div>
        
        <div id="notifications-message"></div>
        
        <button type="submit" class="ti-btn ti-btn-primary" id="save-notifications-btn">
            💾 Save Preferences
        </button>
    </form>
</div>

<!-- Account Information -->
<div class="ti-content-card" style="background: #F8F9FA;">
    <h2>📊 Account Information</h2>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
        <div>
            <strong style="color: #666;">Account Created:</strong><br>
            <?php echo date('F j, Y', strtotime($current_user->user_registered)); ?>
        </div>
        <div>
            <strong style="color: #666;">User ID:</strong><br>
            <?php echo $landlord_id; ?>
        </div>
        <div>
            <strong style="color: #666;">Account Status:</strong><br>
            <span class="ti-badge ti-badge-success">Active</span>
        </div>
        <div>
            <strong style="color: #666;">Total Properties:</strong><br>
            <?php echo ti_get_landlord_property_count($landlord_id); ?>
        </div>
    </div>
</div>

<!-- Danger Zone -->
<div class="ti-content-card" style="border: 2px solid #E74C3C;">
    <h2 style="color: #E74C3C;">⚠️ Danger Zone</h2>
    <p style="margin-bottom: 20px;">
        Irreversible actions that affect your account
    </p>
    
    <div style="background: rgba(231, 76, 60, 0.1); padding: 20px; border-radius: 8px;">
        <h3 style="margin: 0 0 10px 0; font-size: 16px;">Delete Account</h3>
        <p style="margin: 0 0 15px 0; color: #666;">
            Once you delete your account, there is no going back. All your data will be permanently deleted.
        </p>
        <button class="ti-btn ti-btn-danger" id="delete-account-btn">
            🗑️ Delete My Account
        </button>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    
    // Save Profile
    $('#ti-profile-form').on('submit', function(e) {
        e.preventDefault();
        
        const $btn = $('#save-profile-btn');
        const $msg = $('#profile-message');
        
        $btn.prop('disabled', true).text('Saving...');
        $msg.html('');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=ti_update_profile&nonce=<?php echo wp_create_nonce('ti_ajax_nonce'); ?>',
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Saved');
                if (response && response.success) {
                    $msg.html('<div class="ti-alert ti-alert-success">' + msg + '</div>');
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to save profile');
                    $msg.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                }
                $btn.prop('disabled', false).text('💾 Save Changes');
            }
        });
    });
    
    // Change Password
    $('#ti-password-form').on('submit', function(e) {
        e.preventDefault();
        
        const $btn = $('#save-password-btn');
        const $msg = $('#password-message');
        const newPass = $('input[name="new_password"]').val();
        const confirmPass = $('input[name="confirm_password"]').val();
        
        if (newPass !== confirmPass) {
            $msg.html('<div class="ti-alert ti-alert-error">Passwords do not match!</div>');
            return;
        }
        
        $btn.prop('disabled', true).text('Updating...');
        $msg.html('');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=ti_change_password&nonce=<?php echo wp_create_nonce('ti_ajax_nonce'); ?>',
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Password updated.');
                if (response && response.success) {
                    $msg.html('<div class="ti-alert ti-alert-success">' + msg + '</div>');
                    $('#ti-password-form')[0].reset();
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to update password');
                    $msg.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                }
                $btn.prop('disabled', false).text('🔐 Update Password');
            }
        });
    });
    
    // Save Notifications
    $('#ti-notifications-form').on('submit', function(e) {
        e.preventDefault();
        
        const $btn = $('#save-notifications-btn');
        const $msg = $('#notifications-message');
        
        $btn.prop('disabled', true).text('Saving...');
        $msg.html('');
        
        $.ajax({
            url: '<?php echo admin_url('admin-ajax.php'); ?>',
            type: 'POST',
            dataType: 'json',
            data: $(this).serialize() + '&action=ti_update_notifications&nonce=<?php echo wp_create_nonce('ti_ajax_nonce'); ?>',
            success: function(response) {
                var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Preferences saved');
                if (response && response.success) {
                    $msg.html('<div class="ti-alert ti-alert-success">' + msg + '</div>');
                } else {
                    var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to save preferences');
                    $msg.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                }
                $btn.prop('disabled', false).text('💾 Save Preferences');
            }
        });
    });
    
    // Delete Account
    $('#delete-account-btn').on('click', function() {
        const confirmation = prompt('Are you absolutely sure? Type "DELETE" to confirm:');
        
        if (confirmation !== 'DELETE') {
            alert('Account deletion canceled.');
            return;
        }
        
        if (!confirm('This will permanently delete your account and all data. Continue?')) {
            return;
        }
        
        $(this).prop('disabled', true).text('Deleting...');
        
        alert('Account deletion feature:\n\nFor security, account deletion requires email verification.\n\nPlease contact support to initiate account deletion.');
    });
    
});
</script>