<?php
namespace local_coursepulse\task;
defined('MOODLE_INTERNAL') || die();
class process_queue extends \core\task\scheduled_task {
    public function get_name(): string { return get_string('taskprocessqueue', 'local_coursepulse'); }
    public function execute(): void {
        global $DB;
        $lockfactory = \core\lock\lock_config::get_lock_factory('local_coursepulse');
        $lock = $lockfactory->get_lock('process_queue', 0);
        if (!$lock) { mtrace('CoursePulse queue processor already running; skipping this run.'); return; }
        try {
        $limit = max(1, min(1000, (int)(get_config('local_coursepulse', 'batchsize') ?: 200)));
        $records = $DB->get_records_select('local_cp_queue', "status = :status AND nextrun <= :now", ['status' => 'pending', 'now' => time()], 'id ASC', '*', 0, $limit);
        if (!$records) { return; }
        try {
            $adapter = \local_coursepulse\local\adapter_factory::make(); $events = [];
            foreach ($records as $record) {
                $payload = json_decode($record->payload, true) ?: [];
                $userid = (string)$record->userid;
                $adaptertype = get_config('local_coursepulse', 'adapter') ?: 'postgresql';
                if ($adaptertype !== 'moodle' && get_config('local_coursepulse', 'pseudonymise')) { $userid = hash_hmac('sha256', $userid, (string)$GLOBALS['CFG']->passwordsaltmain); }
                $payload['userid'] = $userid;
                $events[] = ['eventkey' => $record->eventkey, 'eventname' => $record->eventname, 'component' => $record->component,
                    'courseid' => (int)$record->courseid, 'userid' => $userid, 'eventtime' => (int)$record->eventtime, 'payload' => $payload];
            }
            $adapter->write($events);
            foreach ($records as $record) { $DB->delete_records('local_cp_queue', ['id' => $record->id]); }
            mtrace('CoursePulse: delivered ' . count($records) . ' events.');
        } catch (\Throwable $e) {
            foreach ($records as $record) {
                $attempts = (int)$record->attempts + 1; $record->attempts = $attempts; $record->timemodified = time();
                $record->lasterror = substr($e->getMessage(), 0, 1000);
                if ($attempts >= max(1, (int)(get_config('local_coursepulse', 'maxattempts') ?: 8))) {
                    if (!$DB->record_exists('local_cp_deadletter', ['eventkey' => $record->eventkey])) {
                        $DB->insert_record('local_cp_deadletter', (object)['queueid' => $record->id, 'eventkey' => $record->eventkey,
                            'eventname' => $record->eventname, 'component' => $record->component, 'courseid' => $record->courseid, 'userid' => $record->userid,
                            'eventtime' => $record->eventtime, 'payload' => $record->payload, 'attempts' => $attempts, 'lasterror' => $record->lasterror, 'timecreated' => time()]);
                    }
                    $DB->delete_records('local_cp_queue', ['id' => $record->id]);
                } else {
                    $delay = min(86400, 30 * (2 ** min(10, $attempts))); $record->nextrun = time() + $delay; $DB->update_record('local_cp_queue', $record);
                }
            }
            mtrace('CoursePulse queue batch failed; retries scheduled or events moved to dead-letter storage.');
        }
        } finally { $lock->release(); }
    }
}
