<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
/** Versioned Moodle external API. All methods enforce course-level capabilities. */
class external extends \external_api {
    public static function get_course_summary_parameters(): \external_function_parameters {
        return new \external_function_parameters(['courseid' => new \external_value(PARAM_INT, 'Course id')]);
    }
    public static function get_course_summary(int $courseid): array {
        global $DB;
        $params = self::validate_parameters(self::get_course_summary_parameters(), ['courseid' => $courseid]);
        $context = \context_course::instance($params['courseid']); self::validate_context($context);
        require_capability('local/coursepulse:viewdashboard', $context);
        return ['courseid' => $courseid, 'activelearners' => (int)$DB->count_records_select('local_cp_activity', 'courseid = :c AND lastseen >= :since', ['c' => $courseid, 'since' => time() - 7 * DAYSECS]),
            'events7d' => (int)$DB->get_field_sql('SELECT COALESCE(SUM(eventcount), 0) FROM {local_cp_buckets} WHERE courseid = :c AND bucketstart >= :since', ['c' => $courseid, 'since' => time() - 7 * DAYSECS]),
            'openalerts' => (int)$DB->count_records('local_cp_alerts', ['courseid' => $courseid, 'status' => 'open'])];
    }
    public static function get_course_summary_returns(): \external_single_structure {
        return new \external_single_structure(['courseid' => new \external_value(PARAM_INT, 'Course id'), 'activelearners' => new \external_value(PARAM_INT, 'Active learners'), 'events7d' => new \external_value(PARAM_INT, 'Queued events in seven days'), 'openalerts' => new \external_value(PARAM_INT, 'Open alerts')]);
    }
}
