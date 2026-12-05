<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
class event_key {
    public static function from_event(array $data, string $secret = ''): string {
        $parts = [(string)($data['eventname'] ?? ''), (string)($data['component'] ?? ''), (string)($data['userid'] ?? 0),
            (string)($data['courseid'] ?? 0), (string)($data['timecreated'] ?? 0), (string)($data['objectid'] ?? 0), (string)($data['contextid'] ?? 0)];
        $message = implode('|', $parts);
        return $secret === '' ? hash('sha256', $message) : hash_hmac('sha256', $message, $secret);
    }
}
