<?php
defined('MOODLE_INTERNAL') || die();
$functions = [
    'local_coursepulse_v1_get_course_summary' => [
        'classname' => 'local_coursepulse\\local\\external', 'methodname' => 'get_course_summary',
        'description' => 'Version 1 CoursePulse course summary API.', 'type' => 'read', 'ajax' => true,
        'capabilities' => 'local/coursepulse:viewdashboard',
    ],
    'local_coursepulse_get_course_summary' => [
        'classname' => 'local_coursepulse\\local\\external', 'methodname' => 'get_course_summary',
        'description' => 'Return a permission-checked CoursePulse course summary.', 'type' => 'read',
        'ajax' => true, 'capabilities' => 'local/coursepulse:viewdashboard',
    ],
];
