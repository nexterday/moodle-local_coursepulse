<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    ['eventname' => '\core\event\course_viewed', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\course_module_viewed', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\user_loggedin', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\user_loggedout', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\user_enrolment_created', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\user_enrolment_deleted', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\grade_item_created', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\user_graded', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\course_completed', 'callback' => '\local_coursepulse\observer::record'],
    ['eventname' => '\core\event\course_module_completion_updated', 'callback' => '\local_coursepulse\observer::record'],
];
