<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
/** Registration is deliberately gated: evidence is recorded, never fabricated by the plugin. */
class model_governance {
    public static function approve(int $modelid, array $card, int $approverid): void {
        global $DB;
        $model = $DB->get_record('local_cp_models', ['id' => $modelid], '*', MUST_EXIST);
        if ((int)$model->createdby === $approverid) { throw new \moodle_exception('modelselfapproval', 'local_coursepulse'); }
        $definition = json_decode($model->modeljson, true) ?: [];
        if (empty($definition['weights']) || !is_array($definition['weights'])) { throw new \invalid_parameter_exception('Model weights are missing.'); }
        $allowed = ['inactivity_days', 'event_count', 'engagement_score'];
        foreach ($definition['weights'] as $feature => $weight) {
            if (!in_array($feature, $allowed, true) || !is_numeric($weight) || !is_finite((float)$weight)) {
                throw new \invalid_parameter_exception('Model contains an unsupported feature or non-numeric weight.');
            }
        }
        if (isset($definition['intercept']) && (!is_numeric($definition['intercept']) || !is_finite((float)$definition['intercept']))) {
            throw new \invalid_parameter_exception('Model intercept must be finite and numeric.');
        }
        $validation = analytics::validate_model_card($card);
        if (!$validation['valid']) { throw new \invalid_parameter_exception(implode(' ', $validation['errors'])); }
        $model->status = 'approved'; $model->approvedby = $approverid;
        $model->metricsjson = json_encode($card, JSON_UNESCAPED_SLASHES); $model->timemodified = time();
        $DB->update_record('local_cp_models', $model);
        audit::record('model_approved', $modelid, ['modelkey' => $model->modelkey, 'version' => $model->version]);
    }
}
