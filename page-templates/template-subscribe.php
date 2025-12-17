<?php
/**
 * Template Name: Subscription Packages
 * File: page-templates/template-subscribe.php
 */

// Check if user is logged in
if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// Check current subscription
$membership_manager = new TI_Membership_Manager();
$current_membership = $membership_manager->get_membership($user_id);

// get_header();
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Your Plan - Tenant Integrity Systems™</title>
    <?php wp_head(); ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #1E3A5F 0%, #2E5C8A 100%);
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 40px 20px;
        }
        
        .subscription-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .navigation-links {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .subscription-header {
            text-align: center;
            color: white;
            margin-bottom: 50px;
        }
        
        .subscription-header h1 {
            font-size: 48px;
            margin: 0 0 15px 0;
            font-weight: 700;
        }
        
        .subscription-header p {
            font-size: 20px;
            opacity: 0.95;
            margin: 0;
        }
        
        .packages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        
        .package-card {
            background: white;
            border-radius: 16px;
            padding: 40px 35px;
            position: relative;
            transition: all 0.3s ease;
            border: 3px solid transparent;
            display: flex;
            flex-direction: column;
        }
        
        .package-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .package-card.featured {
            border-color: #2E5C8A;
            box-shadow: 0 10px 40px rgba(46, 92, 138, 0.3);
        }
        
        .package-card.featured:hover {
            box-shadow: 0 20px 60px rgba(46, 92, 138, 0.4);
        }
        
        .package-card.current {
            border-color: #7BC67E;
            background: linear-gradient(135deg, rgba(123, 198, 126, 0.08), white);
        }
        
        .best-value-badge {
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: #2E5C8A;
            color: white;
            padding: 8px 24px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(46, 92, 138, 0.4);
        }
        
        .current-plan-badge {
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: #7BC67E;
            color: white;
            padding: 8px 24px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(123, 198, 126, 0.4);
        }
        
        .package-name {
            font-size: 28px;
            font-weight: 700;
            color: #1E3A5F;
            margin: 0 0 20px 0;
            text-align: center;
        }
        
        .package-price {
            text-align: center;
            margin-bottom: 25px;
        }
        
        .price-wrapper {
            display: flex;
            align-items: baseline;
            justify-content: center;
            margin-bottom: 8px;
        }
        
        .price-currency {
            font-size: 32px;
            color: #666;
            font-weight: 700;
            margin-right: 4px;
        }
        
        .price-amount {
            font-size: 64px;
            font-weight: 700;
            color: #2E5C8A;
            line-height: 1;
        }
        
        .price-period {
            display: block;
            font-size: 16px;
            color: #666;
            font-weight: 500;
        }
        
        .package-description {
            text-align: center;
            color: #666;
            font-size: 15px;
            margin-bottom: 25px;
            min-height: 42px;
            line-height: 1.4;
        }
        
        .trial-notice {
            text-align: center;
            background: linear-gradient(135deg, rgba(46, 92, 138, 0.1), rgba(74, 144, 226, 0.08));
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 25px;
            color: #2E5C8A;
            font-weight: 700;
            font-size: 14px;
            border: 1px solid rgba(46, 92, 138, 0.2);
        }
        
        .package-features {
            list-style: none;
            padding: 0;
            margin: 0 0 30px 0;
            flex-grow: 1;
        }
        
        .package-features li {
            padding: 14px 0;
            color: #333;
            font-size: 15px;
            border-bottom: 1px solid #f0f0f0;
            text-align: center;
            line-height: 1.4;
        }
        
        .package-features li:last-child {
            border-bottom: none;
        }
        
        .package-cta {
            text-align: center;
            margin-top: auto;
        }
        
        .subscribe-btn {
            display: inline-block;
            width: 100%;
            padding: 16px 32px;
            background: #2E5C8A;
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .subscribe-btn:hover:not(:disabled):not(.current-plan) {
            background: #1E3A5F;
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(46, 92, 138, 0.4);
        }
        
        .subscribe-btn:disabled,
        .subscribe-btn.current-plan {
            background: #7BC67E;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .features-comparison {
            background: white;
            border-radius: 16px;
            padding: 50px;
            margin-top: 60px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        
        .features-comparison h2 {
            text-align: center;
            font-size: 36px;
            color: #1E3A5F;
            margin: 0 0 40px 0;
            font-weight: 700;
        }
        
        .table-wrapper {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            /* Show scrollbar on all devices */
            scrollbar-width: thin;
            scrollbar-color: #2E5C8A #E6E9EF;
        }
        
        .table-wrapper::-webkit-scrollbar {
            height: 8px;
        }
        
        .table-wrapper::-webkit-scrollbar-track {
            background: #E6E9EF;
            border-radius: 10px;
        }
        
        .table-wrapper::-webkit-scrollbar-thumb {
            background: #2E5C8A;
            border-radius: 10px;
        }
        
        .table-wrapper::-webkit-scrollbar-thumb:hover {
            background: #1E3A5F;
        }
        
        .comparison-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }
        
        .comparison-table th {
            background: #2E5C8A;
            color: white;
            padding: 20px;
            font-size: 18px;
            font-weight: 700;
            text-align: center;
        }
        
        .comparison-table th:first-child {
            text-align: left;
            border-radius: 12px 0 0 0;
            position: sticky;
            left: 0;
            background: #2E5C8A;
            z-index: 2;
        }
        
        .comparison-table th:last-child {
            border-radius: 0 12px 0 0;
        }
        
        .comparison-table td {
            padding: 18px 20px;
            text-align: center;
            border-bottom: 1px solid #f0f0f0;
            font-size: 15px;
        }
        
        .comparison-table td:first-child {
            text-align: left;
            font-weight: 600;
            color: #333;
            position: sticky;
            left: 0;
            background: white;
            z-index: 1;
        }
        
        .comparison-table tbody tr:hover {
            background: rgba(46, 92, 138, 0.04);
        }
        
        .comparison-table tbody tr:hover td:first-child {
            background: rgba(46, 92, 138, 0.04);
        }
        
        .comparison-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .scroll-hint {
            display: none;
            text-align: center;
            color: #666;
            font-size: 13px;
            margin-top: 15px;
            font-style: italic;
        }
        
        .check-icon {
            color: #7BC67E;
            font-size: 24px;
            font-weight: bold;
        }
        
        .cross-icon {
            color: #E74C3C;
            font-size: 24px;
            font-weight: bold;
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
        
        .footer-note {
            text-align: center;
            margin-top: 40px;
            color: white;
        }
        
        .footer-note p {
            font-size: 13px;
            opacity: 0.8;
            margin: 0;
        }
        
        @media (max-width: 1024px) {
            .packages-grid {
                grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 30px 15px;
            }
            
            .subscription-header h1 {
                font-size: 32px;
            }
            
            .subscription-header p {
                font-size: 16px;
            }
            
            .packages-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }
            
            .package-card {
                padding: 35px 25px;
            }
            
            .price-amount {
                font-size: 56px;
            }
            
            .features-comparison {
                padding: 30px 20px;
            }
            
            .features-comparison h2 {
                font-size: 28px;
            }
            
            .comparison-table {
                font-size: 14px;
            }
            
            .comparison-table th,
            .comparison-table td {
                padding: 12px 10px;
            }
            
            .scroll-hint {
                display: block;
            }
            
            .comparison-table th:first-child,
            .comparison-table td:first-child {
                min-width: 150px;
                max-width: 150px;
            }
        }
    </style>
</head>

<body>
    <div class="subscription-container">
        
        <div class="navigation-links">
            <a href="<?php echo home_url(); ?>" class="back-link">← Home</a>
            <?php if (current_user_can('landlord')) : ?>
                <a href="<?php echo ti_get_dashboard_url(); ?>" class="back-link">← Dashboard</a>
            <?php endif; ?>
        </div>
        
        <div class="subscription-header">
            <h1>Choose Your Plan</h1>
            <p>Select the perfect plan for your property management needs</p>
        </div>
        
        <div class="packages-grid">
            
            <!-- Basic Plan -->
            <div class="package-card <?php echo ($current_membership && $current_membership->plan_type === 'basic' && $current_membership->subscription_status !== 'canceled') ? 'current' : ''; ?>">
                <?php if ($current_membership && $current_membership->plan_type === 'basic' && $current_membership->subscription_status !== 'canceled') : ?>
                    <div class="current-plan-badge">Current Plan</div>
                <?php endif; ?>
                
                <h2 class="package-name">Basic Plan</h2>
                
                <div class="package-price">
                    <div class="price-wrapper">
                        <span class="price-currency">$</span>
                        <span class="price-amount">29</span>
                    </div>
                    <span class="price-period">Every month</span>
                </div>
                
                <p class="package-description">
                    Perfect for individual landlords with 1 property
                </p>
                
                <div class="trial-notice">
                    ✨ 7 day free trial
                </div>
                
                <ul class="package-features">
                    <li>1 Property included</li>
                    <li>Unlimited assessments</li>
                    <li>Basic integrity reports</li>
                    <li>Email support</li>
                    <li>Mobile access</li>
                </ul>
                
                <div class="package-cta">
                    <?php if ($current_membership && $current_membership->plan_type === 'basic' && $current_membership->subscription_status !== 'canceled') : ?>
                        <button class="subscribe-btn current-plan" disabled>✓ Current Plan</button>
                    <?php else : ?>
                        <button class="subscribe-btn" onclick="selectPlan('basic', 29)">
                            Start Free Trial
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Pro Plan (Best Value) -->
            <div class="package-card featured <?php echo ($current_membership && $current_membership->plan_type === 'pro' && $current_membership->subscription_status !== 'canceled') ? 'current' : ''; ?>">
                <?php if ($current_membership && $current_membership->plan_type === 'pro' && $current_membership->subscription_status !== 'canceled') : ?>
                    <div class="current-plan-badge">Current Plan</div>
                <?php else : ?>
                    <div class="best-value-badge">⭐ Best Value</div>
                <?php endif; ?>
                
                <h2 class="package-name">Pro Plan</h2>
                
                <div class="package-price">
                    <div class="price-wrapper">
                        <span class="price-currency">$</span>
                        <span class="price-amount">49</span>
                    </div>
                    <span class="price-period">Every month</span>
                </div>
                
                <p class="package-description">
                    Ideal for growing property portfolios
                </p>
                
                <div class="trial-notice">
                    ✨ 7 day free trial
                </div>
                
                <ul class="package-features">
                    <li>3 Properties included</li>
                    <li>Unlimited assessments</li>
                    <li>Advanced integrity reports</li>
                    <li>Monthly Integrity Shield™</li>
                    <li>Priority email support</li>
                    <li>Custom branding</li>
                    <li>Export reports (PDF)</li>
                </ul>
                
                <div class="package-cta">
                    <?php if ($current_membership && $current_membership->plan_type === 'pro' && $current_membership->subscription_status !== 'canceled') : ?>
                        <button class="subscribe-btn current-plan" disabled>✓ Current Plan</button>
                    <?php else : ?>
                        <button class="subscribe-btn" onclick="selectPlan('pro', 49)">
                            Start Free Trial
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Enterprise Plan -->
            <div class="package-card <?php echo ($current_membership && $current_membership->plan_type === 'enterprise' && $current_membership->subscription_status !== 'canceled') ? 'current' : ''; ?>">
                <?php if ($current_membership && $current_membership->plan_type === 'enterprise' && $current_membership->subscription_status !== 'canceled') : ?>
                    <div class="current-plan-badge">Current Plan</div>
                <?php endif; ?>
                
                <h2 class="package-name">Enterprise</h2>
                
                <div class="package-price">
                    <div class="price-wrapper">
                        <span class="price-currency">$</span>
                        <span class="price-amount">99</span>
                    </div>
                    <span class="price-period">Every month</span>
                </div>
                
                <p class="package-description">
                    For property management companies
                </p>
                
                <div class="trial-notice">
                    ✨ 14 day free trial
                </div>
                
                <ul class="package-features">
                    <li>Unlimited Properties</li>
                    <li>Unlimited assessments</li>
                    <li>Premium integrity reports</li>
                    <li>Monthly Integrity Shield™</li>
                    <li>Priority phone support</li>
                    <li>White-label branding</li>
                    <li>API access</li>
                    <li>Dedicated account manager</li>
                    <li>Custom integrations</li>
                </ul>
                
                <div class="package-cta">
                    <?php if ($current_membership && $current_membership->plan_type === 'enterprise' && $current_membership->subscription_status !== 'canceled') : ?>
                        <button class="subscribe-btn current-plan" disabled>✓ Current Plan</button>
                    <?php else : ?>
                        <button class="subscribe-btn" onclick="selectPlan('enterprise', 99)">
                            Start Free Trial
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
        
        <!-- Features Comparison -->
        <div class="features-comparison">
            <h2>Compare All Features</h2>
            <div class="table-wrapper">
                <table class="comparison-table">
                    <thead>
                        <tr>
                            <th>Feature</th>
                            <th>Basic</th>
                            <th>Pro</th>
                            <th>Enterprise</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Properties Included</strong></td>
                            <td>1</td>
                            <td>3</td>
                            <td>Unlimited</td>
                        </tr>
                        <tr>
                            <td><strong>7-Day Integrity Assessments</strong></td>
                            <td><span class="check-icon">✓</span></td>
                            <td><span class="check-icon">✓</span></td>
                            <td><span class="check-icon">✓</span></td>
                        </tr>
                        <tr>
                            <td><strong>Monthly Integrity Shield™</strong></td>
                            <td><span class="cross-icon">✗</span></td>
                            <td><span class="check-icon">✓</span></td>
                            <td><span class="check-icon">✓</span></td>
                        </tr>
                        <tr>
                            <td><strong>Integrity Reports</strong></td>
                            <td>Basic</td>
                            <td>Advanced</td>
                            <td>Premium</td>
                        </tr>
                        <tr>
                            <td><strong>Export Reports (PDF)</strong></td>
                            <td><span class="cross-icon">✗</span></td>
                            <td><span class="check-icon">✓</span></td>
                            <td><span class="check-icon">✓</span></td>
                        </tr>
                        <tr>
                            <td><strong>Custom Branding</strong></td>
                            <td><span class="cross-icon">✗</span></td>
                            <td><span class="check-icon">✓</span></td>
                            <td>White-label</td>
                        </tr>
                        <tr>
                            <td><strong>API Access</strong></td>
                            <td><span class="cross-icon">✗</span></td>
                            <td><span class="cross-icon">✗</span></td>
                            <td><span class="check-icon">✓</span></td>
                        </tr>
                        <tr>
                            <td><strong>Support</strong></td>
                            <td>Email</td>
                            <td>Priority Email</td>
                            <td>Phone + Dedicated Manager</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="scroll-hint">← Swipe to view all plans →</p>
        </div>
        
        <div class="footer-note">
            <p>© 2025 RTO Funding LLC — Licensed use of Tenant Integrity Systems™</p>
        </div>
        
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function selectPlan(planType, price) {
            if (!confirm('Start your free trial for the ' + planType.toUpperCase() + ' plan?')) {
                return;
            }

            // Redirect to on-site payment page with selected plan
            window.location.href = '<?php echo esc_url(home_url('/payment')); ?>?plan=' + encodeURIComponent(planType) + '&price=' + encodeURIComponent(price);
        }
    </script>

    <?php wp_footer(); ?>
</body>
</html>