<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
class adapter_factory {
    public static function make(): adapter {
        $type = get_config('local_coursepulse', 'adapter') ?: 'postgresql';
        switch ($type) {
            case 'moodle': return new moodle_adapter();
            case 'postgresql': return new postgresql_adapter();
            case 'mysql': return new mysql_adapter();
            case 'clickhouse': case 'opensearch': case 'mongodb_gateway': case 'kafka_rest':
                return new http_adapter($type);
            default: throw new \moodle_exception('unsupportedadapter', 'local_coursepulse', '', $type);
        }
    }
}
