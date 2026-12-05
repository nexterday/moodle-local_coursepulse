<?php
namespace local_coursepulse;
defined('MOODLE_INTERNAL') || die();

/** Request-path observer: minimal local writes only; never performs external I/O. */
class observer {
    public static function record(\core\event\base $event): void {
        global $DB;
        if (!get_config('local_coursepulse', 'enabled')) { return; }
        $data = $event->get_data();
        $userid = (int)($data['userid'] ?? 0);
        $courseid = (int)($data['courseid'] ?? 0);
        $payload = [
            'eventname' => $event->eventname, 'component' => $event->component,
            'action' => $event->action, 'target' => $event->target,
            'objecttable' => $event->objecttable, 'objectid' => $event->objectid,
            'contextid' => $event->contextid, 'courseid' => $courseid,
            'userid' => $userid, 'timecreated' => $event->timecreated,
        ];
        $key = \local_coursepulse\local\event_key::from_event($payload, (string)$GLOBALS['CFG']->passwordsaltmain);
        if ($DB->record_exists('local_cp_queue', ['eventkey' => $key])) { return; }
        $now = time();
        try {
            $DB->insert_record('local_cp_queue', (object)[
                'eventname' => substr($event->eventname, 0, 255), 'component' => substr($event->component, 0, 100),
                'courseid' => $courseid, 'userid' => $userid, 'eventtime' => (int)$event->timecreated,
                'payload' => json_encode($payload, JSON_UNESCAPED_SLASHES), 'status' => 'pending',
                'attempts' => 0, 'nextrun' => $now, 'timecreated' => $now, 'timemodified' => $now,
                'lasterror' => null, 'eventkey' => $key,
            ]);
        } catch (\dml_write_exception $e) {
            if ($DB->record_exists('local_cp_queue', ['eventkey' => $key])) { return; }
            throw $e;
        }
        if ($userid > 0 && $courseid > 1) {
            $activity = $DB->get_record('local_cp_activity', ['userid' => $userid, 'courseid' => $courseid]);
            if ($activity) {
                $activity->eventcount = (int)$activity->eventcount + 1;
                $activity->lastseen = max((int)$activity->lastseen, (int)$event->timecreated);
                $DB->update_record('local_cp_activity', $activity);
            } else {
                $DB->insert_record('local_cp_activity', (object)['userid' => $userid, 'courseid' => $courseid,
                    'eventcount' => 1, 'firstseen' => (int)$event->timecreated, 'lastseen' => (int)$event->timecreated]);
            }
            $bucket = (int)(floor((int)$event->timecreated / 3600) * 3600);
            $row = $DB->get_record('local_cp_buckets', ['userid' => $userid, 'courseid' => $courseid, 'bucketstart' => $bucket]);
            if ($row) { $row->eventcount++; $DB->update_record('local_cp_buckets', $row); }
            else { $DB->insert_record('local_cp_buckets', (object)['userid' => $userid, 'courseid' => $courseid, 'bucketstart' => $bucket, 'eventcount' => 1]); }
        }
    }
}
