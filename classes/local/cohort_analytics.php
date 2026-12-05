<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();

class cohort_analytics {
    /** Descriptive Moodle-group comparison with minimum-cell suppression. */
    public static function get_group_comparison(int $courseid, int $minimumcell = 5): array {
        global $DB;
        $groups = groups_get_all_groups($courseid);
        $result = [];
        foreach ($groups as $group) {
            $members = groups_get_members($group->id, 'u.id', 'u.id');
            $membercount = count($members);
            if ($membercount < $minimumcell) {
                $result[] = ['name' => format_string($group->name), 'suppressed' => true, 'learners' => null, 'observed' => null, 'mean_events' => null];
                continue;
            }
            [$insql, $params] = $DB->get_in_or_equal(array_keys($members), SQL_PARAMS_NAMED, 'uid');
            $params['courseid'] = $courseid;
            $stats = $DB->get_record_sql("SELECT AVG(eventcount) AS mean_events, COUNT(id) AS observed FROM {local_cp_activity} WHERE courseid = :courseid AND userid $insql", $params);
            $observed = (int)($stats->observed ?? 0);
            if ($observed < $minimumcell) {
                $result[] = ['name' => format_string($group->name), 'suppressed' => true, 'learners' => null, 'observed' => null, 'mean_events' => null];
                continue;
            }
            $result[] = ['name' => format_string($group->name), 'suppressed' => false, 'learners' => $membercount,
                'observed' => $observed, 'mean_events' => round((float)$stats->mean_events, 1)];
        }
        return $result;
    }
}
