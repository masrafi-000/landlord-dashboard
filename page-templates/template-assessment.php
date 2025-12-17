<?php
/**
 * Template Name: Assessment Page (Public)
 * File: page-templates/template-assessment.php
 */

$token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';

if (empty($token)) {
    wp_redirect(home_url());
    exit;
}

$assessment_handler = new TI_Assessment_Handler();
$start_result = $assessment_handler->start_assessment($token);

if (!$start_result['success']) {
    $error_message = $start_result['message'];
}

$applicant = isset($start_result['applicant']) ? $start_result['applicant'] : null;
$already_started = isset($start_result['already_started']) ? $start_result['already_started'] : false;

// Get property details
if ($applicant) {
    global $wpdb;
    $property = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}ti_properties WHERE id = %d",
        $applicant->property_id
    ));
    
    $current_day = $assessment_handler->get_current_day($applicant->id);
    
    // Check if today's assessment is completed
    $today_completed = $wpdb->get_var($wpdb->prepare(
        "SELECT is_completed FROM {$wpdb->prefix}ti_assessments 
        WHERE applicant_id = %d AND day_number = %d",
        $applicant->id,
        $current_day
    ));
}

require_once TI_PATH . 'templates/ti-header.php';
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Integrity Assessment™ - Tenant Integrity Systems</title>
    <?php wp_head(); ?>
    <style>
        body {
            background: linear-gradient(135deg, #1E3A5F 0%, #2E5C8A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 20px;
        }
        
        .assessment-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }
        
        .assessment-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .assessment-logo {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .assessment-header h1 {
            font-size: 28px;
            color: #1E3A5F;
            margin: 0 0 10px 0;
        }
        
        .assessment-property {
            background: #F8F9FA;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #2E5C8A;
        }
        
        .progress-tracker {
            display: flex;
            justify-content: space-between;
            margin: 30px 0;
            padding: 0;
            list-style: none;
        }
        
        .progress-day {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #E0E6ED;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #666;
            position: relative;
        }
        
        .progress-day.completed {
            background: #7BC67E;
            color: white;
        }
        
        .progress-day.current {
            background: #4A90E2;
            color: white;
            box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.2);
        }
        
        .assessment-form {
            margin-top: 30px;
        }
        
        .question-group {
            margin-bottom: 25px;
        }
        
        .question-label {
            font-weight: 600;
            color: #1E3A5F;
            margin-bottom: 10px;
            display: block;
            font-size: 16px;
        }
        
        .question-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E0E6ED;
            border-radius: 8px;
            font-size: 15px;
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }
        
        .question-input:focus {
            outline: none;
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }
        
        .submit-btn {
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
        }
        
        .submit-btn:hover {
            background: #1E3A5F;
            transform: translateY(-2px);
        }
        
        .submit-btn:disabled {
            background: #95A5A6;
            cursor: not-allowed;
            transform: none;
        }
        
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: rgba(123, 198, 126, 0.15);
            color: #2D5F2F;
            border-left: 4px solid #7BC67E;
        }
        
        .alert-error {
            background: rgba(231, 76, 60, 0.15);
            color: #7D1F1F;
            border-left: 4px solid #E74C3C;
        }
        
        .alert-info {
            background: rgba(74, 144, 226, 0.15);
            color: #1F4E7D;
            border-left: 4px solid #4A90E2;
        }
        
        .completion-message {
            text-align: center;
            padding: 40px 20px;
        }
        
        .completion-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        
        .spinner {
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
    <div class="assessment-container">
        
        <?php if (isset($error_message)) : ?>
            <!-- Error State -->
            <div class="assessment-header">
                <div class="assessment-logo">❌</div>
                <h1>Assessment Unavailable</h1>
            </div>
            <div class="alert alert-error">
                <?php echo esc_html($error_message); ?>
            </div>
            
        <?php elseif ($applicant && $property) : ?>
            
            <!-- Valid Assessment -->
            <div class="assessment-header">
                <div class="assessment-logo">🏠</div>
                <h1>7-Day Integrity Assessment™</h1>
                <p>Hi <?php echo esc_html($applicant->full_name); ?>!</p>
            </div>
            
            <div class="assessment-property">
                <strong>Property:</strong><br>
                <?php echo esc_html($property->street_address); ?>
                <?php if ($property->unit_apt) : ?>
                    , Unit <?php echo esc_html($property->unit_apt); ?>
                <?php endif; ?><br>
                <?php echo esc_html($property->city); ?>, <?php echo esc_html($property->state); ?> <?php echo esc_html($property->zip_code); ?>
            </div>
            
            <!-- Progress Tracker -->
            <ul class="progress-tracker">
                <?php for ($i = 1; $i <= 7; $i++) : ?>
                    <li class="progress-day <?php 
                        echo $i < $current_day ? 'completed' : '';
                        echo $i === $current_day ? 'current' : '';
                    ?>">
                        <?php echo $i; ?>
                    </li>
                <?php endfor; ?>
            </ul>
            
            <div id="message-container"></div>
            
            <?php if ($applicant->status === 'completed') : ?>
                <!-- Completed All Days -->
                <div class="completion-message">
                    <div class="completion-icon">🎉</div>
                    <h2>Congratulations!</h2>
                    <p>You have completed all 7 days of the Integrity Assessment.</p>
                    <p>Your landlord will review your application and contact you shortly.</p>
                </div>
                
            <?php elseif ($today_completed) : ?>
                <!-- Today Already Completed -->
                <div class="alert alert-success">
                    <strong>✓ Day <?php echo $current_day; ?> Completed!</strong><br>
                    Great job! Come back tomorrow for Day <?php echo ($current_day + 1); ?>.
                </div>
                <div class="completion-message">
                    <div class="completion-icon">✅</div>
                    <p>See you tomorrow!</p>
                </div>
                
            <?php else : ?>
                <!-- Today's Assessment Form -->
                <div class="alert alert-info">
                    <strong>Day <?php echo $current_day; ?> of 7</strong><br>
                    Please answer these questions honestly. This takes about 2-3 minutes.
                </div>
                
                <form id="assessment-form" class="assessment-form">
                    <div class="question-group">
                        <label class="question-label">
                            1. How was your day today?
                        </label>
                        <textarea name="answer_1" 
                                  class="question-input" 
                                  placeholder="Share briefly about your day..."
                                  required></textarea>
                    </div>
                    
                    <div class="question-group">
                        <label class="question-label">
                            2. Did you complete any important tasks or responsibilities today?
                        </label>
                        <textarea name="answer_2" 
                                  class="question-input" 
                                  placeholder="Describe what you accomplished..."
                                  required></textarea>
                    </div>
                    
                    <div class="question-group">
                        <label class="question-label">
                            3. What are you looking forward to tomorrow?
                        </label>
                        <textarea name="answer_3" 
                                  class="question-input" 
                                  placeholder="Share your plans or goals..."
                                  required></textarea>
                    </div>
                    
                    <input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
                    <input type="hidden" name="action" value="ti_submit_assessment">
                    
                    <button type="submit" id="submit-btn" class="submit-btn">
                        Submit Day <?php echo $current_day; ?> Assessment
                    </button>
                </form>
            <?php endif; ?>
            
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #E0E6ED;">
            <p style="color: #999; font-size: 13px; margin: 0;">
                Powered by <strong>Tenant Integrity Systems™</strong>
            </p>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        jQuery(document).ready(function($) {
            $('#assessment-form').on('submit', function(e) {
                e.preventDefault();
                
                const $form = $(this);
                const $submitBtn = $('#submit-btn');
                const $messageContainer = $('#message-container');
                
                // Validate all fields filled
                let allFilled = true;
                $form.find('textarea[required]').each(function() {
                    if (!$(this).val().trim()) {
                        allFilled = false;
                        $(this).css('border-color', '#E74C3C');
                    } else {
                        $(this).css('border-color', '#E0E6ED');
                    }
                });
                
                if (!allFilled) {
                    $messageContainer.html('<div class="alert alert-error">Please answer all questions before submitting.</div>');
                    return;
                }
                
                $submitBtn.prop('disabled', true).html('Submitting... <span class="spinner"></span>');
                $messageContainer.html('');
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    dataType: 'json',
                    data: $form.serialize(),
                    success: function(response) {
                        var msg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Assessment submitted.');
                        
                        if (response && response.success) {
                            $messageContainer.html('<div class="alert alert-success">' + msg + '</div>');
                            
                            var completed = false;
                            if (response.data && typeof response.data.completed !== 'undefined') {
                                completed = !!response.data.completed;
                            } else if (typeof response.completed !== 'undefined') {
                                completed = !!response.completed;
                            }

                            if (completed) {
                                // All 7 days completed
                                setTimeout(function() {
                                    location.reload();
                                }, 2000);
                            } else {
                                // Day completed, come back tomorrow
                                $form.fadeOut();
                                setTimeout(function() {
                                    location.reload();
                                }, 2000);
                            }
                        } else {
                            var errMsg = (response && response.data && response.data.message) ? response.data.message : (response && response.message ? response.message : 'Failed to submit assessment');
                            $messageContainer.html('<div class="alert alert-error">' + errMsg + '</div>');
                            $submitBtn.prop('disabled', false).html('Submit Day <?php echo $current_day; ?> Assessment');
                        }
                    },
                    error: function() {
                        $messageContainer.html('<div class="alert alert-error">Something went wrong. Please try again.</div>');
                        $submitBtn.prop('disabled', false).html('Submit Day <?php echo $current_day; ?> Assessment');
                    }
                });
            });
        });
    </script>

    <?php
    require_once TI_PATH . 'templates/ti-footer.php';
    ?>