<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
class report {
    public static function export_course_csv(int $courseid): string {
        global $DB;
        $rows = $DB->get_records('local_cp_activity', ['courseid' => $courseid], 'lastseen DESC');
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['user_id', 'event_count', 'first_seen_utc', 'last_seen_utc', 'days_inactive', 'engagement_score']);
        foreach ($rows as $r) {
            $days = (int)floor(max(0, time() - $r->lastseen) / DAYSECS);
            fputcsv($out, [(int)$r->userid, (int)$r->eventcount, gmdate('c', $r->firstseen), gmdate('c', $r->lastseen), $days,
                analytics::engagement_score((int)$r->eventcount, $days, 0)]);
        }
        rewind($out); $csv = stream_get_contents($out); fclose($out); return $csv;
    }
}
