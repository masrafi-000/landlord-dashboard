<?php
/**
 * Tenant Integrity Systems™ - Report Generator
 * File: tenant-integrity/includes/class-report-generator.php
 */

if (!defined('ABSPATH')) {
    exit;
}

class TI_Report_Generator {
    
    private $reports_table;
    
    public function __construct() {
        global $wpdb;
        $this->reports_table = $wpdb->prefix . 'ti_reports';
    }
    
    /**
     * Generate Assessment Report
     */
    public function generate_assessment_report($applicant_id) {
        global $wpdb;
        
        // Get applicant details
        $applicant = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ti_applicants WHERE id = %d",
            $applicant_id
        ));
        
        if (!$applicant) {
            return false;
        }
        
        // Get property details
        $property = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ti_properties WHERE id = %d",
            $applicant->property_id
        ));
        
        // Get all assessments
        $assessments = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ti_assessments 
            WHERE applicant_id = %d 
            ORDER BY day_number ASC",
            $applicant_id
        ), ARRAY_A);
        
        // Calculate integrity score
        $integrity_score = ti_calculate_integrity_score($applicant_id);
        
        // Calculate metrics
        $metrics = $this->calculate_metrics($assessments);
        
        // Prepare report data
        $report_data = array(
            'applicant' => array(
                'id' => $applicant->id,
                'full_name' => $applicant->full_name,
                'mobile_number' => $applicant->mobile_number,
                'email' => $applicant->email,
                'status' => $applicant->status
            ),
            'property' => array(
                'street_address' => $property->street_address,
                'unit_apt' => $property->unit_apt,
                'city' => $property->city,
                'state' => $property->state,
                'zip_code' => $property->zip_code
            ),
            'assessment' => array(
                'start_date' => $applicant->assessment_start_date,
                'end_date' => $applicant->assessment_end_date,
                'total_days' => count($assessments),
                'completed_days' => $metrics['completed_days']
            ),
            'integrity_score' => $integrity_score,
            'metrics' => $metrics,
            'daily_responses' => $assessments,
            'insights' => $this->generate_insights($assessments, $integrity_score),
            'generated_at' => current_time('mysql')
        );
        
        // Save report to database
        $existing_report = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$this->reports_table} WHERE applicant_id = %d",
            $applicant_id
        ));
        
        if ($existing_report) {
            // Update existing report
            $wpdb->update(
                $this->reports_table,
                array(
                    'integrity_score' => $integrity_score,
                    'report_data' => json_encode($report_data),
                    'generated_at' => current_time('mysql')
                ),
                array('id' => $existing_report)
            );
            $report_id = $existing_report;
        } else {
            // Create new report
            $wpdb->insert(
                $this->reports_table,
                array(
                    'applicant_id' => $applicant_id,
                    'property_id' => $applicant->property_id,
                    'integrity_score' => $integrity_score,
                    'report_data' => json_encode($report_data),
                    'report_type' => 'assessment'
                )
            );
            $report_id = $wpdb->insert_id;
        }
        
        ti_log_activity('Report generated', array('report_id' => $report_id, 'applicant_id' => $applicant_id));
        
        return $report_id;
    }
    
    /**
     * Calculate Metrics
     */
    private function calculate_metrics($assessments) {
        $completed_days = 0;
        $total_response_length = 0;
        $on_time_completions = 0;
        $completion_times = array();
        
        foreach ($assessments as $assessment) {
            if ($assessment['is_completed']) {
                $completed_days++;
                
                // Calculate response length
                $length = strlen($assessment['answer_1']) + strlen($assessment['answer_2']) + strlen($assessment['answer_3']);
                $total_response_length += $length;
                
                // Track completion time
                if ($assessment['completed_at']) {
                    $completion_times[] = $assessment['completed_at'];
                }
            }
        }
        
        $avg_response_length = $completed_days > 0 ? round($total_response_length / $completed_days) : 0;
        $completion_rate = round(($completed_days / 7) * 100);
        
        // Calculate consistency
        $consistency_score = $this->calculate_consistency($completion_times);
        
        return array(
            'completed_days' => $completed_days,
            'completion_rate' => $completion_rate,
            'avg_response_length' => $avg_response_length,
            'consistency_score' => $consistency_score,
            'total_responses' => $completed_days * 3
        );
    }
    
    /**
     * Calculate Consistency Score
     */
    private function calculate_consistency($completion_times) {
        if (count($completion_times) < 2) {
            return 100;
        }
        
        $intervals = array();
        for ($i = 1; $i < count($completion_times); $i++) {
            $time1 = strtotime($completion_times[$i - 1]);
            $time2 = strtotime($completion_times[$i]);
            $hours_diff = abs($time2 - $time1) / 3600;
            $intervals[] = $hours_diff;
        }
        
        // Ideal is ~24 hours between completions
        $deviations = array_map(function($interval) {
            return abs($interval - 24);
        }, $intervals);
        
        $avg_deviation = array_sum($deviations) / count($deviations);
        
        // Score: lower deviation = higher score
        $score = max(0, 100 - ($avg_deviation * 2));
        
        return round($score);
    }
    
    /**
     * Generate Insights
     */
    private function generate_insights($assessments, $integrity_score) {
        $insights = array();
        
        // Score-based insight
        if ($integrity_score >= 90) {
            $insights[] = array(
                'type' => 'positive',
                'icon' => '🌟',
                'title' => 'Outstanding Performance',
                'message' => 'This applicant demonstrated exceptional consistency and commitment throughout the 7-day assessment.'
            );
        } elseif ($integrity_score >= 80) {
            $insights[] = array(
                'type' => 'positive',
                'icon' => '✅',
                'title' => 'Strong Performance',
                'message' => 'This applicant showed strong commitment and completed all requirements consistently.'
            );
        } elseif ($integrity_score >= 70) {
            $insights[] = array(
                'type' => 'neutral',
                'icon' => '👍',
                'title' => 'Satisfactory Performance',
                'message' => 'This applicant completed the assessment with adequate consistency.'
            );
        } else {
            $insights[] = array(
                'type' => 'warning',
                'icon' => '⚠️',
                'title' => 'Below Average Performance',
                'message' => 'This applicant showed inconsistent completion patterns during the assessment.'
            );
        }
        
        // Completion insight
        $completed = count(array_filter($assessments, function($a) {
            return $a['is_completed'];
        }));
        
        if ($completed === 7) {
            $insights[] = array(
                'type' => 'positive',
                'icon' => '💯',
                'title' => 'Perfect Completion',
                'message' => 'Completed all 7 days without missing any check-ins.'
            );
        } elseif ($completed >= 5) {
            $insights[] = array(
                'type' => 'neutral',
                'icon' => '📊',
                'title' => 'Good Completion Rate',
                'message' => "Completed {$completed} out of 7 days."
            );
        }
        
        // Response quality insight
        $total_words = 0;
        foreach ($assessments as $assessment) {
            if ($assessment['is_completed']) {
                $words = str_word_count($assessment['answer_1'] . ' ' . $assessment['answer_2'] . ' ' . $assessment['answer_3']);
                $total_words += $words;
            }
        }
        
        $avg_words = $completed > 0 ? round($total_words / $completed) : 0;
        
        if ($avg_words > 100) {
            $insights[] = array(
                'type' => 'positive',
                'icon' => '✍️',
                'title' => 'Detailed Responses',
                'message' => 'Provided thoughtful and detailed answers averaging ' . $avg_words . ' words per day.'
            );
        } elseif ($avg_words > 50) {
            $insights[] = array(
                'type' => 'neutral',
                'icon' => '📝',
                'title' => 'Adequate Responses',
                'message' => 'Provided sufficient responses averaging ' . $avg_words . ' words per day.'
            );
        } else {
            $insights[] = array(
                'type' => 'warning',
                'icon' => '📋',
                'title' => 'Brief Responses',
                'message' => 'Responses were brief, averaging ' . $avg_words . ' words per day.'
            );
        }
        
        return $insights;
    }
    
    /**
     * Get Report by Applicant ID
     */
    public function get_report($applicant_id) {
        global $wpdb;
        
        $report = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$this->reports_table} WHERE applicant_id = %d",
            $applicant_id
        ));
        
        if ($report && $report->report_data) {
            $report->report_data = json_decode($report->report_data, true);
        }
        
        return $report;
    }
    
    /**
     * Mark Report as Viewed
     */
    public function mark_as_viewed($report_id, $landlord_id) {
        global $wpdb;
        
        $wpdb->update(
            $this->reports_table,
            array(
                'viewed_by_landlord' => 1,
                'viewed_at' => current_time('mysql')
            ),
            array('id' => $report_id)
        );
        
        ti_log_activity('Report viewed', array('report_id' => $report_id, 'landlord_id' => $landlord_id));
    }
    
    /**
     * Get Score Color
     */
    public static function get_score_color($score) {
        if ($score >= 90) return '#27AE60'; // Excellent - Green
        if ($score >= 80) return '#7BC67E'; // Good - Light Green
        if ($score >= 70) return '#F5B041'; // Fair - Yellow
        if ($score >= 60) return '#E67E22'; // Poor - Orange
        return '#E74C3C'; // Very Poor - Red
    }
    
    /**
     * Get Score Label
     */
    public static function get_score_label($score) {
        if ($score >= 90) return 'Excellent';
        if ($score >= 80) return 'Good';
        if ($score >= 70) return 'Fair';
        if ($score >= 60) return 'Poor';
        return 'Very Poor';
    }
    
    /**
     * Get Recommendation
     */
    public static function get_recommendation($score) {
        if ($score >= 85) {
            return array(
                'text' => 'Highly Recommended',
                'icon' => '🌟',
                'color' => '#27AE60',
                'description' => 'This applicant demonstrated exceptional integrity and consistency.'
            );
        } elseif ($score >= 75) {
            return array(
                'text' => 'Recommended',
                'icon' => '✅',
                'color' => '#7BC67E',
                'description' => 'This applicant showed strong commitment and reliability.'
            );
        } elseif ($score >= 65) {
            return array(
                'text' => 'Consider with Caution',
                'icon' => '⚠️',
                'color' => '#F5B041',
                'description' => 'This applicant met minimum requirements but showed some inconsistencies.'
            );
        } else {
            return array(
                'text' => 'Not Recommended',
                'icon' => '❌',
                'color' => '#E74C3C',
                'description' => 'This applicant did not demonstrate sufficient consistency or commitment.'
            );
        }
    }
}