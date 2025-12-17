<?php
/**
 * Template Name: Landlord Registration
 * File: page-templates/template-register.php
 */

// Redirect if already logged in
if (is_user_logged_in()) {
    wp_redirect(ti_get_dashboard_url());
    exit;
}

require_once TI_PATH . 'templates/ti-header.php';
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Tenant Integrity Systems™</title>
    <?php wp_head(); ?>
    <style>
        body {
            background: linear-gradient(135deg, #1E3A5F 0%, #2E5C8A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .ti-auth-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 480px;
            width: 90%;
            padding: 40px;
            margin: 20px;
        }
        
        .ti-auth-header {
            text-align: center;
            margin-bottom: 35px;
        }
        
        .ti-auth-logo {
            font-size: 48px;
            margin-bottom: 15px;
        }
        
        .ti-auth-header h1 {
            font-size: 28px;
            color: #1E3A5F;
            margin: 0 0 10px 0;
            font-weight: 700;
        }
        
        .ti-auth-header p {
            color: #666;
            margin: 0;
            font-size: 15px;
        }
        
        .ti-auth-form {
            margin-top: 30px;
        }
        
        .ti-form-group {
            margin-bottom: 20px;
        }
        
        .ti-form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }
        
        .ti-form-label .required {
            color: #E74C3C;
        }
        
        .ti-form-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E0E6ED;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        
        .ti-form-input:focus {
            outline: none;
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }
        
        .ti-form-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }
        
        .ti-form-checkbox input {
            margin-top: 4px;
        }
        
        .ti-form-checkbox label {
            font-size: 14px;
            color: #666;
            line-height: 1.5;
        }
        
        .ti-btn-submit {
            width: 100%;
            padding: 16px;
            background: #2E5C8A;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 25px;
        }
        
        .ti-btn-submit:hover {
            background: #1E3A5F;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 92, 138, 0.3);
        }
        
        .ti-btn-submit:disabled {
            background: #95A5A6;
            cursor: not-allowed;
            transform: none;
        }
        
        .ti-alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .ti-alert-success {
            background: rgba(123, 198, 126, 0.15);
            color: #2D5F2F;
            border-left: 4px solid #7BC67E;
        }
        
        .ti-alert-error {
            background: rgba(231, 76, 60, 0.15);
            color: #7D1F1F;
            border-left: 4px solid #E74C3C;
        }
        
        .ti-auth-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #E0E6ED;
            color: #666;
            font-size: 14px;
        }
        
        .ti-auth-footer a {
            color: #2E5C8A;
            font-weight: 600;
            text-decoration: none;
        }
        
        .ti-auth-footer a:hover {
            text-decoration: underline;
        }
        
        .ti-spinner {
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top: 3px solid white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 0.8s linear infinite;
            display: inline-block;
            margin-left: 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .ti-features {
            background: #F8F9FA;
            padding: 20px;
            border-radius: 8px;
            margin: 25px 0;
        }
        
        .ti-features h3 {
            font-size: 16px;
            color: #1E3A5F;
            margin: 0 0 15px 0;
            font-weight: 600;
        }
        
        .ti-features ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .ti-features li {
            padding: 8px 0;
            color: #666;
            font-size: 14px;
        }
        
        .ti-features li:before {
            content: "✓";
            color: #7BC67E;
            font-weight: 700;
            margin-right: 10px;
        }
    </style>
</head>

<body>
    <div class="ti-auth-container">
        <div class="ti-auth-header">
            <div class="ti-auth-logo">🏠</div>
            <h1>Join Tenant Integrity Systems™</h1>
            <p>Start managing your properties with confidence</p>
        </div>
        
        <div id="ti-message-container"></div>
        
        <form id="ti-registration-form" class="ti-auth-form">
            <div class="ti-form-group">
                <label class="ti-form-label">
                    Full Name <span class="required">*</span>
                </label>
                <input type="text" name="full_name" class="ti-form-input" placeholder="John Doe" required>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    Email Address <span class="required">*</span>
                </label>
                <input type="email" name="email" class="ti-form-input" placeholder="john@example.com" required>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    Phone Number <span class="required">*</span>
                </label>
                <input type="tel" name="phone" class="ti-form-input" placeholder="(555) 123-4567" required>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    Password <span class="required">*</span>
                </label>
                <input type="password" name="password" class="ti-form-input" placeholder="Min. 8 characters" required minlength="8">
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">
                    Confirm Password <span class="required">*</span>
                </label>
                <input type="password" name="confirm_password" class="ti-form-input" placeholder="Re-enter password" required minlength="8">
            </div>
            
            <div class="ti-features">
                <h3>What You'll Get:</h3>
                <ul>
                    <li>First property included in membership</li>
                    <li>7-day Integrity Assessment™ system</li>
                    <li>Monthly Integrity Shield™ tracking</li>
                    <li>Automated tenant communications</li>
                    <li>Professional integrity reports</li>
                </ul>
            </div>
            
            <div class="ti-form-group">
                <div class="ti-form-checkbox">
                    <input type="checkbox" name="terms" id="ti-terms" required>
                    <label for="ti-terms">
                        I agree to the <a href="#" target="_blank">Terms of Service</a> and <a href="#" target="_blank">Privacy Policy</a>
                    </label>
                </div>
            </div>
            
            <button type="submit" class="ti-btn-submit" id="ti-submit-btn">
                Create Account & Continue to Payment
            </button>
            
            <input type="hidden" name="action" value="ti_register_user">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ti_register_nonce'); ?>">
        </form>
        
        <div class="ti-auth-footer">
            Already have an account? <a href="<?php echo esc_url( add_query_arg('redirect_to', rawurlencode(ti_get_dashboard_url()), ti_get_login_url()) ); ?>">Login here</a>
        </div>
    </div>

    <script>
        jQuery(document).ready(function($) {
            $('#ti-registration-form').on('submit', function(e) {
                e.preventDefault();
                
                const $form = $(this);
                const $submitBtn = $('#ti-submit-btn');
                const $messageContainer = $('#ti-message-container');
                
                // Validate password match
                const password = $('input[name="password"]').val();
                const confirmPassword = $('input[name="confirm_password"]').val();
                
                if (password !== confirmPassword) {
                    $messageContainer.html('<div class="ti-alert ti-alert-error">Passwords do not match!</div>');
                    return;
                }
                
                // Disable submit button
                $submitBtn.prop('disabled', true).html('Creating Account... <span class="ti-spinner"></span>');
                $messageContainer.html('');
                
                // Submit via AJAX
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: $form.serialize(),
                    success: function(response) {
                        var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Account created.');
                        var redirectUrl = (response && response.data && response.data.redirect_url) ? response.data.redirect_url : (response && response.redirect_url ? response.redirect_url : window.location.href);
                        if (response && response.success) {
                            $messageContainer.html('<div class="ti-alert ti-alert-success">' + msg + '</div>');
                            // Use server-provided redirect (Stripe checkout or dashboard)
                            setTimeout(function() {
                                window.location.href = redirectUrl;
                            }, 1000);
                        } else {
                            var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to create account.');
                            $messageContainer.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                            $submitBtn.prop('disabled', false).html('Create Account & Continue to Payment');
                        }
                    },
                    error: function() {
                        $messageContainer.html('<div class="ti-alert ti-alert-error">Something went wrong. Please try again.</div>');
                        $submitBtn.prop('disabled', false).html('Create Account & Continue to Payment');
                    }
                });
            });
        });
    </script>

    <?php
    require_once TI_PATH . 'templates/ti-footer.php';
    ?>