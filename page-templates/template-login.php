<?php
/**
 * Template Name: Landlord Login
 * File: page-templates/template-login.php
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
    <title>Login - Tenant Integrity Systems™</title>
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
            max-width: 440px;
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
            align-items: center;
            gap: 8px;
        }
        
        .ti-form-checkbox label {
            font-size: 14px;
            color: #666;
        }
        
        .ti-forgot-password {
            text-align: right;
            margin-top: -10px;
            margin-bottom: 20px;
        }
        
        .ti-forgot-password a {
            color: #2E5C8A;
            font-size: 14px;
            text-decoration: none;
            font-weight: 500;
        }
        
        .ti-forgot-password a:hover {
            text-decoration: underline;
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
            margin-top: 10px;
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
        
        .ti-alert-info {
            background: rgba(74, 144, 226, 0.15);
            color: #1F4E7D;
            border-left: 4px solid #4A90E2;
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
    </style>
</head>

<body>
    <div class="ti-auth-container">
        <div class="ti-auth-header">
            <div class="ti-auth-logo">🏠</div>
            <h1>Welcome Back</h1>
            <p>Login to your landlord dashboard</p>
        </div>
        
        <div id="ti-message-container">
            <?php
            // Show messages from URL params
            if (isset($_GET['registered']) && $_GET['registered'] === 'success') {
                echo '<div class="ti-alert ti-alert-success">Account created! Please complete payment to activate your account.</div>';
            }
            if (isset($_GET['payment']) && $_GET['payment'] === 'success') {
                echo '<div class="ti-alert ti-alert-success">Payment successful! You can now login to your dashboard.</div>';
            }
            if (isset($_GET['subscription']) && $_GET['subscription'] === 'inactive') {
                echo '<div class="ti-alert ti-alert-info">Your subscription is inactive. Please update your payment method.</div>';
            }
            ?>
        </div>
        
        <form id="ti-login-form" class="ti-auth-form">
            <div class="ti-form-group">
                <label class="ti-form-label">Email Address</label>
                <input type="email" name="username" class="ti-form-input" placeholder="your@email.com" required autofocus>
            </div>
            
            <div class="ti-form-group">
                <label class="ti-form-label">Password</label>
                <input type="password" name="password" class="ti-form-input" placeholder="Enter your password" required>
            </div>
            
            <div class="ti-form-group">
                <div class="ti-form-checkbox">
                    <input type="checkbox" name="remember" id="ti-remember">
                    <label for="ti-remember">Remember me</label>
                </div>
            </div>
            
            <div class="ti-forgot-password">
                <a href="<?php echo wp_lostpassword_url(); ?>">Forgot password?</a>
            </div>
            
            <button type="submit" class="ti-btn-submit" id="ti-submit-btn">
                Login to Dashboard
            </button>
            
            <input type="hidden" name="action" value="ti_login_user">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ti_login_nonce'); ?>">
        </form>
        
        <div class="ti-auth-footer">
            Don't have an account? <a href="<?php echo home_url('/register'); ?>">Register here</a>
        </div>
    </div>

    <script>
        jQuery(document).ready(function($) {
            $('#ti-login-form').on('submit', function(e) {
                e.preventDefault();
                
                const $form = $(this);
                const $submitBtn = $('#ti-submit-btn');
                const $messageContainer = $('#ti-message-container');
                
                // Disable submit button
                $submitBtn.prop('disabled', true).html('Logging in... <span class="ti-spinner"></span>');
                $messageContainer.html('');
                
                // Submit via AJAX
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: $form.serialize(),
                    success: function(response) {
                        var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Logged in successfully.');
                        var redirectUrl = (response && response.data && response.data.redirect_url) ? response.data.redirect_url : (response && response.redirect_url ? response.redirect_url : '<?php echo esc_js(ti_get_dashboard_url()); ?>');
                        
                        if (response && response.success) {
                            $messageContainer.html('<div class="ti-alert ti-alert-success">' + msg + '</div>');
                            // Use server-provided redirect URL if present (allows returning to requested page)
                            setTimeout(function() {
                                window.location.href = redirectUrl;
                            }, 500);
                        } else {
                            var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Login failed.');
                            $messageContainer.html('<div class="ti-alert ti-alert-error">' + errMsg + '</div>');
                            $submitBtn.prop('disabled', false).html('Login to Dashboard');
                        }
                    },
                    error: function() {
                        $messageContainer.html('<div class="ti-alert ti-alert-error">Something went wrong. Please try again.</div>');
                        $submitBtn.prop('disabled', false).html('Login to Dashboard');
                    }
                });
            });
        });
    </script>

    <?php
    require_once TI_PATH . 'templates/ti-footer.php';
    ?>