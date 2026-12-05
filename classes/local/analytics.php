<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();

/** Deterministic, privacy-minimised analytics calculations shared by UI and tests. */
class analytics {
    public static function engagement_score(int $events, int $daysinactive, int $activeweeks, int $windowdays = 28): int {
        $windowdays = max(1, $windowdays);
        $recency = 100 - min(100, (int)round(max(0, $daysinactive) * 100 / $windowdays));
        $frequency = min(100, (int)round(max(0, $events) * 2));
        $consistency = min(100, (int)round(max(0, $activeweeks) * 25));
        return (int)round(($recency * 0.45) + ($frequency * 0.30) + ($consistency * 0.25));
    }

    /** A transparent inactivity heuristic; not a prediction of attainment or failure. */
    public static function inactivity_score(int $daysinactive, int $windowdays = 14): int {
        return (int)max(0, min(100, round(max(0, $daysinactive) * 100 / max(1, $windowdays))));
    }

    /** Validate a proposed model card before an institution may mark it approved. */
    public static function validate_model_card(array $card): array {
        $required = ['outcome', 'horizon_days', 'dataset_id', 'train_period', 'test_period', 'auc', 'brier', 'calibration_slope', 'subgroup_metrics', 'drift_baseline', 'drift_threshold', 'fairness_review', 'sample_counts', 'calibration_method', 'reviewer'];
        $missing = array_values(array_diff($required, array_keys($card)));
        $errors = [];
        if ($missing) { $errors[] = 'Missing model-card fields: ' . implode(', ', $missing); }
        $ranges = ['auc' => [0, 1], 'brier' => [0, 1], 'calibration_slope' => [0, 2]];
        foreach ($ranges as $metric => [$min, $max]) {
            if (isset($card[$metric]) && (!is_numeric($card[$metric]) || (float)$card[$metric] < $min || (float)$card[$metric] > $max)) {
                $errors[] = 'Invalid metric: ' . $metric;
            }
        }
        if (isset($card['test_period'], $card['train_period']) && (string)$card['test_period'] === (string)$card['train_period']) {
            $errors[] = 'Training and test periods must be distinct.';
        }
        if (isset($card['horizon_days']) && (!is_numeric($card['horizon_days']) || (int)$card['horizon_days'] < 1 || (int)$card['horizon_days'] > 365)) { $errors[] = 'Invalid prediction horizon.'; }
        foreach (['outcome', 'dataset_id', 'train_period', 'test_period', 'reviewer', 'fairness_review', 'calibration_method', 'drift_baseline'] as $field) {
            if (isset($card[$field]) && (!is_string($card[$field]) || trim($card[$field]) === '')) { $errors[] = 'Invalid model-card field: ' . $field; }
        }
        if (empty($card['subgroup_metrics']) || !is_array($card['subgroup_metrics'])) { $errors[] = 'Subgroup performance evidence is required.'; }
        if (empty($card['sample_counts']) || !is_array($card['sample_counts']) || empty($card['sample_counts']['train']) || empty($card['sample_counts']['test'])) { $errors[] = 'Training and test sample counts are required.'; }
        if (!isset($card['drift_threshold']) || !is_numeric($card['drift_threshold']) || (float)$card['drift_threshold'] <= 0 || empty($card['calibration_method']) || empty($card['fairness_review'])) {
            $errors[] = 'Fairness, positive drift threshold and calibration evidence are required.';
        }
        return ['valid' => !$errors, 'errors' => $errors];
    }
}
