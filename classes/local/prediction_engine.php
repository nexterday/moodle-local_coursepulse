<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
class prediction_engine {
    public static function predict(array $features, array $model): float {
        $z = (float)($model['intercept'] ?? 0.0);
        foreach (($model['weights'] ?? []) as $key => $weight) { $z += (float)$weight * (float)($features[$key] ?? 0.0); }
        // Numerically stable logistic transform.
        if ($z >= 0) { $e = exp(-min(700, $z)); return 1.0 / (1.0 + $e); }
        $e = exp(max(-700, $z)); return $e / (1.0 + $e);
    }
}
