<?php
namespace local_coursepulse\task;
defined('MOODLE_INTERNAL') || die();
class cleanup extends \core\task\scheduled_task {
    public function get_name(): string { return get_string('taskcleanup', 'local_coursepulse'); }
    public function execute(): void {
        global $DB;
        $days = max(30, (int)(get_config('local_coursepulse', 'retentiondays') ?: 180));
        $cutoff = time() - ($days * DAYSECS);
        $DB->delete_records_select('local_cp_queue', 'eventtime < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_activity', 'lastseen < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_buckets', 'bucketstart < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_eventstore', 'eventtime < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_deadletter', 'timecreated < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_alerts', 'timemodified < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_notes', 'timecreated < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_predictions', 'timecreated < :cutoff', ['cutoff' => $cutoff]);
        $DB->delete_records_select('local_cp_audit', 'timecreated < :cutoff', ['cutoff' => $cutoff]);
    }
}
