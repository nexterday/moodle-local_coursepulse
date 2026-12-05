<?php
namespace local_coursepulse;
defined('MOODLE_INTERNAL') || die();
use local_coursepulse\local\analytics;
class analytics_test extends \advanced_testcase {
    public function test_inactivity_score_is_bounded_and_monotonic(): void {
        $this->assertSame(0, analytics::inactivity_score(0, 14));
        $this->assertSame(50, analytics::inactivity_score(7, 14));
        $this->assertSame(100, analytics::inactivity_score(21, 14));
    }
    public function test_engagement_score_is_bounded(): void {
        $score = analytics::engagement_score(1000, 0, 20);
        $this->assertGreaterThanOrEqual(0, $score); $this->assertLessThanOrEqual(100, $score);
    }
    public function test_model_card_requires_governance_evidence(): void {
        $this->assertFalse(analytics::validate_model_card([])['valid']);
        $card = ['outcome'=>'completion','horizon_days'=>30,'dataset_id'=>'approved-dataset-1','train_period'=>'2024','test_period'=>'2025','auc'=>0.75,'brier'=>0.15,'calibration_slope'=>0.95,'subgroup_metrics'=>['group_a'=>['auc'=>0.7]],'drift_baseline'=>'psi-v1','drift_threshold'=>0.2,'fairness_review'=>'reviewed','sample_counts'=>['train'=>1000,'test'=>300],'calibration_method'=>'isotonic','reviewer'=>'independent-reviewer'];
        $this->assertTrue(analytics::validate_model_card($card)['valid']);
    }
}
