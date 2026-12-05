<?php
require('../../config.php');
require_login();
$courseid = required_param('courseid', PARAM_INT);
$context = context_course::instance($courseid);
require_capability('local/coursepulse:viewdashboard', $context);
require_sesskey();
\local_coursepulse\local\audit::record('course_csv_exported', $courseid);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="coursepulse-course-' . $courseid . '.csv"');
echo \local_coursepulse\local\report::export_course_csv($courseid);
exit;
