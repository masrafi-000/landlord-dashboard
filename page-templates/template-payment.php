<?php
/**
 * Template Name: Payment Page
 * File: page-templates/template-payment.php
 */

if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// Determine selected plan from query string
$plan = isset($_GET['plan']) ? sanitize_text_field($_GET['plan']) : 'pro';
$price = isset($_GET['price']) ? floatval($_GET['price']) : 49.99;

// get_header();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Complete Payment - Tenant Integrity Systems™</title>
    <?php wp_head(); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1E3A5F 0%, #2E5C8A 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .payment-container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .back-link {
            display: inline-block;
            color: white;
            text-decoration: none;
            font-size: 16px;
            margin-bottom: 30px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateX(-5px);
        }
        
        .payment-wrap {
            background: white;
            padding: 50px 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .payment-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .payment-header h1 {
            font-size: 36px;
            color: #1E3A5F;
            margin: 0 0 15px 0;
            font-weight: 700;
        }
        
        .plan-summary {
            background: linear-gradient(135deg, rgba(46, 92, 138, 0.1), rgba(74, 144, 226, 0.1));
            padding: 20px;
            border-radius: 12px;
            border: 2px solid #2E5C8A;
            margin-bottom: 35px;
        }
        
        .plan-summary p {
            font-size: 18px;
            color: #333;
            margin: 0;
        }
        
        .plan-summary strong {
            color: #2E5C8A;
            font-size: 20px;
            font-weight: 700;
        }
        
        .plan-price {
            display: block;
            font-size: 32px;
            color: #2E5C8A;
            font-weight: 700;
            margin-top: 10px;
        }
        
        #payment-status {
            margin-bottom: 20px;
            min-height: 20px;
        }
        
        .form-row {
            margin-bottom: 25px;
        }
        
        .form-row label {
            display: block;
            font-size: 15px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        
        .form-row input[type="text"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E6E9EF;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #F9FAFB;
        }
        
        .form-row input[type="text"]:focus {
            outline: none;
            border-color: #2E5C8A;
            background: white;
            box-shadow: 0 0 0 3px rgba(46, 92, 138, 0.1);
        }
        
        #card-element {
            padding: 14px 16px;
            border: 2px solid #E6E9EF;
            border-radius: 8px;
            background: #F9FAFB;
            transition: all 0.3s ease;
        }
        
        #card-element.StripeElement--focus {
            border-color: #2E5C8A;
            background: white;
            box-shadow: 0 0 0 3px rgba(46, 92, 138, 0.1);
        }
        
        .submit-btn {
            width: 100%;
            background: #2E5C8A;
            color: white;
            padding: 16px 32px;
            border-radius: 50px;
            border: none;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .submit-btn:hover:not(:disabled) {
            background: #1E3A5F;
            transform: scale(1.02);
            box-shadow: 0 10px 30px rgba(46, 92, 138, 0.4);
        }
        
        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        #payment-message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 8px;
            font-size: 15px;
            text-align: center;
            min-height: 20px;
        }
        
        #payment-message:not(:empty) {
            background: rgba(231, 76, 60, 0.1);
            color: #C0392B;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }
        
        .security-note {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #E6E9EF;
        }
        
        .security-note p {
            font-size: 13px;
            color: #666;
            margin: 5px 0;
        }
        
        .security-icon {
            color: #7BC67E;
            font-size: 20px;
            margin-right: 5px;
        }
        
        .processing-indicator {
            display: none;
            text-align: center;
            color: #2E5C8A;
            font-weight: 600;
            margin-top: 15px;
        }
        
        .processing-indicator.active {
            display: block;
        }
        
        .spinner {
            border: 3px solid rgba(46, 92, 138, 0.3);
            border-top: 3px solid #2E5C8A;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            animation: spin 0.8s linear infinite;
            display: inline-block;
            margin-right: 10px;
            vertical-align: middle;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .payment-wrap {
                padding: 35px 25px;
            }
            
            .payment-header h1 {
                font-size: 28px;
            }
            
            .plan-price {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <a href="<?php echo esc_url(home_url('/subscribe')); ?>" class="back-link">← Back to Plans</a>
        
        <div class="payment-wrap">
            <div class="payment-header">
                <h1>Complete Payment</h1>
            </div>
            
            <div class="plan-summary">
                <p>Selected Plan: <strong><?php echo esc_html(ucfirst($plan)); ?> Plan</strong></p>
                <span class="plan-price"><?php echo esc_html(ti_format_currency($price)); ?> / month</span>
            </div>

            <div id="payment-status" role="status"></div>

            <div class="form-row">
                <label for="cardholder-name">Cardholder Name</label>
                <input id="cardholder-name" type="text" placeholder="Jane Doe" value="<?php echo esc_attr($current_user->display_name); ?>" />
            </div>

            <div class="form-row">
                <label>Card Details</label>
                <div id="card-element"></div>
            </div>

            <div class="form-row">
                <button id="pay-button" class="submit-btn">
                    Pay <?php echo esc_html(ti_format_currency($price)); ?>
                </button>
            </div>
            
            <div class="processing-indicator" id="processing-indicator">
                <span class="spinner"></span>
                Processing your payment securely...
            </div>

            <div id="payment-message"></div>
            
            <div class="security-note">
                <p><span class="security-icon">🔒</span> Your payment information is secure and encrypted</p>
                <p style="margin-top: 10px; font-size: 12px;">Powered by Stripe</p>
            </div>
        </div>
    </div>

    <script src="https://js.stripe.com/v3/"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    (function(){
        const stripeKey = '<?php echo esc_js(get_option('ti_stripe_publishable_key', '')); ?>';
        if (!stripeKey) {
            document.getElementById('payment-message').innerText = 'Stripe publishable key is not configured.';
            document.getElementById('pay-button').disabled = true;
            return;
        }

        const stripe = Stripe(stripeKey);
        const elements = stripe.elements();
        const card = elements.create('card', {
            style: {
                base: {
                    fontSize: '16px',
                    color: '#333',
                    '::placeholder': {
                        color: '#aab7c4',
                    },
                },
            },
        });
        card.mount('#card-element');

        const payButton = document.getElementById('pay-button');
        const processingIndicator = document.getElementById('processing-indicator');
        const paymentMessage = document.getElementById('payment-message');
        
        payButton.addEventListener('click', function(e){
            e.preventDefault();
            payButton.disabled = true;
            processingIndicator.classList.add('active');
            paymentMessage.innerText = '';

            const cardholderName = document.getElementById('cardholder-name').value || '<?php echo esc_js($current_user->display_name); ?>';

            stripe.createPaymentMethod({
                type: 'card',
                card: card,
                billing_details: { 
                    name: cardholderName, 
                    email: '<?php echo esc_js($current_user->user_email); ?>' 
                }
            }).then(function(result){
                if (result.error) {
                    paymentMessage.innerText = result.error.message;
                    payButton.disabled = false;
                    processingIndicator.classList.remove('active');
                    return;
                }

                // Send payment_method to server to create subscription
                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                    action: 'ti_create_subscription_with_payment',
                    nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>',
                    plan_type: '<?php echo esc_js($plan); ?>',
                    payment_method: result.paymentMethod.id
                }, function(resp){
                    if (!resp || !resp.success) {
                        paymentMessage.innerText = resp?.data?.message || 'Server error occurred';
                        payButton.disabled = false;
                        processingIndicator.classList.remove('active');
                        return;
                    }

                    const data = resp.data;
                    if (data.requires_action) {
                        // Handle 3DS
                        stripe.handleCardAction(data.client_secret).then(function(handleResult){
                            if (handleResult.error) {
                                paymentMessage.innerText = handleResult.error.message;
                                payButton.disabled = false;
                                processingIndicator.classList.remove('active');
                                return;
                            }

                            // Confirm on server
                            $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                                action: 'ti_confirm_subscription',
                                nonce: '<?php echo wp_create_nonce('ti_ajax_nonce'); ?>',
                                subscription_id: data.subscription_id
                            }, function(confirmResp){
                                if (confirmResp && confirmResp.success) {
                                    window.location.href = '<?php echo esc_url(ti_get_dashboard_url()); ?>';
                                } else {
                                    paymentMessage.innerText = confirmResp?.data?.message || 'Subscription confirmation failed';
                                    payButton.disabled = false;
                                    processingIndicator.classList.remove('active');
                                }
                            });
                        });
                    } else {
                        // Success
                        window.location.href = '<?php echo esc_url(ti_get_dashboard_url()); ?>';
                    }
                }).fail(function(){
                    paymentMessage.innerText = 'Connection error. Please try again.';
                    payButton.disabled = false;
                    processingIndicator.classList.remove('active');
                });
            });
        });
    })();
    </script>

    <?php wp_footer(); ?>
</body>
</html>