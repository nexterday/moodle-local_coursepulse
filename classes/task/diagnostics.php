<?php
namespace local_coursepulse\task;
defined('MOODLE_INTERNAL') || die();
class diagnostics extends \core\task\scheduled_task {
    public function get_name(): string { return get_string('taskdiagnostics', 'local_coursepulse'); }
    public function execute(): void {
        global $DB;
        $pending = $DB->count_records('local_cp_queue', ['status' => 'pending']);
        $dead = $DB->count_records('local_cp_deadletter');
        $DB->insert_record('local_cp_audit', (object)['actorid' => 0, 'actionname' => 'scheduled_diagnostics', 'targetid' => 0,
            'details' => json_encode(['pending' => $pending, 'deadletter' => $dead, 'adapter' => get_config('local_coursepulse', 'adapter')]), 'timecreated' => time()]);
        mtrace('CoursePulse diagnostics: pending=' . $pending . ', dead-letter=' . $dead);
    }
}
