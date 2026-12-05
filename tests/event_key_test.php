<?php
namespace local_coursepulse;
defined('MOODLE_INTERNAL') || die();
use local_coursepulse\local\event_key;
class event_key_test extends \advanced_testcase {
    public function test_event_key_is_deterministic_and_changes_with_identity(): void {
        $event = ['eventname'=>'\\core\\event\\course_viewed','component'=>'core','userid'=>7,'courseid'=>4,'timecreated'=>123,'objectid'=>0,'contextid'=>9];
        $original = event_key::from_event($event);
        $this->assertSame($original, event_key::from_event($event));
        $event['userid'] = 8;
        $this->assertNotSame($original, event_key::from_event($event));
    }
}
