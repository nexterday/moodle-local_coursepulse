<?php
require('../../config.php');
require_login();
$courseid = optional_param('courseid', SITEID, PARAM_INT);
$course = get_course($courseid); $context = context_course::instance($courseid);
require_capability('local/coursepulse:viewdashboard', $context);
$PAGE->set_url(new moodle_url('/local/coursepulse/index.php', ['courseid' => $courseid]));
$PAGE->set_context($context); $PAGE->set_title(get_string('dashboard', 'local_coursepulse')); $PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header(); global $DB;
$since7 = time() - 7 * DAYSECS; $since28 = time() - 28 * DAYSECS;
$active = $DB->count_records_select('local_cp_activity', 'courseid = :c AND lastseen >= :s', ['c' => $courseid, 's' => $since7]);
$alerts = $DB->get_records('local_cp_alerts', ['courseid' => $courseid, 'status' => 'open'], 'score DESC', '*', 0, 100);
$events = (int)$DB->get_field_sql('SELECT COALESCE(SUM(eventcount), 0) FROM {local_cp_buckets} WHERE courseid = :c AND bucketstart >= :s', ['c' => $courseid, 's' => $since7]);
$learners = $DB->get_records('local_cp_activity', ['courseid' => $courseid], 'lastseen DESC', '*', 0, 100);
echo $OUTPUT->heading(get_string('dashboard', 'local_coursepulse'));
echo html_writer::tag('p', get_string('dashboard_notice', 'local_coursepulse'), ['class' => 'alert alert-info']);
$kpis = new html_table(); $kpis->attributes['class'] = 'generaltable coursepulse-kpis';
$kpis->data = [[get_string('activelearners', 'local_coursepulse') . ': ' . (int)$active, get_string('events7d', 'local_coursepulse') . ': ' . (int)$events, get_string('openalerts', 'local_coursepulse') . ': ' . count($alerts)]];
echo html_writer::table($kpis);
echo html_writer::tag('p', html_writer::link(new moodle_url('/local/coursepulse/export.php', ['courseid' => $courseid, 'sesskey' => sesskey()]), get_string('exportcsv', 'local_coursepulse')));
// Hour x weekday heatmap (aggregated counts; no names in this visualisation).
$heat = []; for ($d = 0; $d < 7; $d++) { $heat[$d] = array_fill(0, 24, 0); }
$buckets = $DB->get_records_select('local_cp_buckets', 'courseid = :c AND bucketstart >= :s', ['c' => $courseid, 's' => $since28]);
foreach ($buckets as $b) { $day = (int)gmdate('w', $b->bucketstart); $hour = (int)gmdate('G', $b->bucketstart); $heat[$day][$hour] += (int)$b->eventcount; }
$heatTable = new html_table(); $heatTable->head = array_merge([get_string('weekday', 'local_coursepulse')], range(0, 23));
$daynames = [get_string('sunday', 'calendar'), get_string('monday', 'calendar'), get_string('tuesday', 'calendar'), get_string('wednesday', 'calendar'), get_string('thursday', 'calendar'), get_string('friday', 'calendar'), get_string('saturday', 'calendar')];
foreach ($heat as $d => $hours) { $max = max(1, max($hours)); $cells = [$daynames[$d]]; foreach ($hours as $v) { $shade = (int)round(100 * $v / $max); $cells[] = html_writer::tag('span', (string)$v, ['title' => $v . ' events', 'style' => 'display:block;padding:3px;background:rgba(30,120,190,' . (0.08 + 0.72 * $shade / 100) . ')']); } $heatTable->data[] = $cells; }
echo $OUTPUT->heading(get_string('heatmap', 'local_coursepulse'), 3); echo html_writer::table($heatTable);
// Timeline: aggregate by day, intentionally omit personal content and URLs.
$timeline = $DB->get_records_sql("SELECT bucketstart, SUM(eventcount) AS total FROM {local_cp_buckets} WHERE courseid = :c AND bucketstart >= :s GROUP BY bucketstart ORDER BY bucketstart DESC", ['c' => $courseid, 's' => $since7]);
echo $OUTPUT->heading(get_string('timeline', 'local_coursepulse'), 3);
$timelineTable = new html_table(); $timelineTable->head = [get_string('time', 'moodle'), get_string('events', 'local_coursepulse')];
$daily = []; foreach ($timeline as $t) { $day = gmdate('Y-m-d', $t->bucketstart); $daily[$day] = ($daily[$day] ?? 0) + (int)$t->total; }
foreach ($daily as $day => $total) { $timelineTable->data[] = [$day, $total]; }
if ($timelineTable->data) { echo html_writer::table($timelineTable); } else { echo $OUTPUT->notification(get_string('nodata', 'local_coursepulse'), 'notifymessage'); }
// Learner-level signal table.
echo $OUTPUT->heading(get_string('engagement', 'local_coursepulse'), 3);
$learnerTable = new html_table(); $learnerTable->head = [get_string('learner', 'local_coursepulse'), get_string('events', 'local_coursepulse'), get_string('lastseen', 'local_coursepulse'), get_string('engagementscore', 'local_coursepulse')];
foreach ($learners as $r) {
    $u = $DB->get_record('user', ['id' => $r->userid], 'id,firstname,lastname', IGNORE_MISSING);
    $days = (int)floor(max(0, time() - $r->lastseen) / DAYSECS);
    $learnerbuckets = $DB->get_records_select('local_cp_buckets', 'userid = :u AND courseid = :c AND bucketstart >= :since', ['u'=>$r->userid,'c'=>$courseid,'since'=>$since28]);
    $recentcount = 0; $activeweeks = [];
    foreach ($learnerbuckets as $bucket) { $recentcount += (int)$bucket->eventcount; $activeweeks[(int)floor($bucket->bucketstart / (7 * DAYSECS))] = true; }
    $score = \local_coursepulse\local\analytics::engagement_score($recentcount, $days, count($activeweeks), 28);
    $learnerTable->data[] = [$u ? fullname($u) : get_string('deleteduser', 'local_coursepulse'), (int)$r->eventcount, userdate($r->lastseen), $score . '/100'];
}
if ($learnerTable->data) { echo html_writer::table($learnerTable); }
echo $OUTPUT->heading(get_string('cohortcomparison', 'local_coursepulse'), 3);
$cohorts = \local_coursepulse\local\cohort_analytics::get_group_comparison($courseid, 5);
$cohorttable = new html_table(); $cohorttable->head = [get_string('group'), get_string('learners'), get_string('observedlearners', 'local_coursepulse'), get_string('mean_events', 'local_coursepulse')];
foreach ($cohorts as $cohort) { $cohorttable->data[] = [$cohort['name'], $cohort['suppressed'] ? get_string('suppressed', 'local_coursepulse') : $cohort['learners'], $cohort['suppressed'] ? get_string('suppressed', 'local_coursepulse') : $cohort['observed'], $cohort['suppressed'] ? get_string('suppressed', 'local_coursepulse') : $cohort['mean_events']]; }
if ($cohorttable->data) { echo html_writer::table($cohorttable); } else { echo $OUTPUT->notification(get_string('nogroups', 'local_coursepulse'), 'notifymessage'); }
if (get_config('local_coursepulse', 'allowmodelpredictions')) {
    echo $OUTPUT->heading(get_string('predictions', 'local_coursepulse'), 3);
    $predictions = $DB->get_records_sql("SELECT p.*, m.outcome AS modeloutcome FROM {local_cp_predictions} p JOIN {local_cp_models} m ON m.id = p.modelid JOIN (SELECT modelid, userid, courseid, MAX(timecreated) AS latest FROM {local_cp_predictions} WHERE courseid = :courseid GROUP BY modelid, userid, courseid) latest ON latest.modelid = p.modelid AND latest.userid = p.userid AND latest.courseid = p.courseid AND latest.latest = p.timecreated WHERE p.courseid = :courseid2 ORDER BY p.probability DESC", ['courseid' => $courseid, 'courseid2' => $courseid]);
    $pt = new html_table(); $pt->head = [get_string('learner','local_coursepulse'), get_string('outcome','local_coursepulse'), get_string('probability','local_coursepulse'), get_string('humanreview','local_coursepulse')];
    foreach ($predictions as $prediction) { $u = $DB->get_record('user', ['id'=>$prediction->userid], 'id,firstname,lastname', IGNORE_MISSING); $pt->data[] = [$u ? fullname($u) : get_string('deleteduser','local_coursepulse'), s($prediction->modeloutcome), round((float)$prediction->probability * 100, 1) . '%', get_string('required')]; }
    if ($pt->data) { echo html_writer::table($pt); }
    echo html_writer::tag('p', get_string('predictionwarning','local_coursepulse'), ['class'=>'alert alert-warning']);
}
echo $OUTPUT->heading(get_string('alerts', 'local_coursepulse'), 3);
$alertTable = new html_table(); $alertTable->head = [get_string('learner', 'local_coursepulse'), get_string('alerttype', 'local_coursepulse'), get_string('severity', 'local_coursepulse'), get_string('score', 'local_coursepulse'), get_string('details', 'local_coursepulse')];
foreach ($alerts as $a) { $u = $DB->get_record('user', ['id' => $a->userid], 'id,firstname,lastname', IGNORE_MISSING); $alertTable->data[] = [$u ? fullname($u) : get_string('deleteduser', 'local_coursepulse'), s($a->alerttype), s($a->severity), (int)$a->score, s($a->details) . ' ' . html_writer::link(new moodle_url('/local/coursepulse/intervention.php', ['courseid'=>$courseid,'userid'=>$a->userid]), get_string('interventions','local_coursepulse'))]; }
if ($alertTable->data) { echo html_writer::table($alertTable); } else { echo $OUTPUT->notification(get_string('noalerts', 'local_coursepulse'), 'notifymessage'); }
echo $OUTPUT->footer();
