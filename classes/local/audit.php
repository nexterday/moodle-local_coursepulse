<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
class audit {
    public static function record(string $action, int $targetid = 0, array $details = []): void {
        global $DB, $USER;
        $DB->insert_record('local_cp_audit', (object)[
            'actorid' => (int)($USER->id ?? 0), 'actionname' => substr($action, 0, 100),
            'targetid' => $targetid, 'details' => json_encode($details, JSON_UNESCAPED_SLASHES), 'timecreated' => time(),
        ]);
    }
}
