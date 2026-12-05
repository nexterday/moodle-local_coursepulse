<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
class moodle_adapter implements adapter {
    public function write(array $events): void {
        global $DB;
        foreach ($events as $event) {
            if ($DB->record_exists('local_cp_eventstore', ['eventkey' => $event['eventkey']])) { continue; }
            $DB->insert_record('local_cp_eventstore', (object)[
                'eventname' => $event['eventname'], 'component' => $event['component'], 'courseid' => $event['courseid'],
                'userid' => (int)$event['userid'], 'eventtime' => $event['eventtime'], 'payload' => json_encode($event), 'eventkey' => $event['eventkey'],
            ]);
        }
    }
    public function healthcheck(): array { global $DB; return ['ok' => true, 'backend' => $DB->get_dbfamily()]; }
}
