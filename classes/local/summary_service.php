<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
class summary_service {
    /** Invoke an institution-supplied provider only after explicit compliance gates. */
    public static function summarize(array $aggregates): string {
        if (!get_config('local_coursepulse', 'ai_enabled') || !get_config('local_coursepulse', 'ai_consent_confirmed') || !get_config('local_coursepulse', 'ai_dpa_approved') || !get_config('local_coursepulse', 'ai_region_approved')) {
            throw new \moodle_exception('aisummaryblocked', 'local_coursepulse');
        }
        $classname = trim((string)get_config('local_coursepulse', 'ai_provider_class'));
        if (!$classname || !class_exists($classname)) { throw new \moodle_exception('aiprovidermissing', 'local_coursepulse'); }
        $provider = new $classname();
        if (!$provider instanceof summary_provider) { throw new \moodle_exception('aiproviderinvalid', 'local_coursepulse'); }
        $safe = [];
        foreach ($aggregates as $key => $value) { if (preg_match('/^[a-z0-9_]{1,40}$/i', (string)$key) && is_numeric($value)) { $safe[$key] = (float)$value; } }
        return $provider->summarize($safe);
    }
}
