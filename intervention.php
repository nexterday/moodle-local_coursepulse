<?php
require('../../config.php'); require_login();
$courseid = required_param('courseid', PARAM_INT); $userid = required_param('userid', PARAM_INT);
$context = context_course::instance($courseid); require_capability('local/coursepulse:viewdashboard', $context);
if (!is_enrolled($context, $userid, '', true)) { throw new moodle_exception('notenrolled', 'error'); }
$PAGE->set_url(new moodle_url('/local/coursepulse/intervention.php', ['courseid'=>$courseid,'userid'=>$userid])); $PAGE->set_context($context);
$PAGE->set_title(get_string('interventions', 'local_coursepulse')); $PAGE->set_heading(get_string('interventions', 'local_coursepulse'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') { require_sesskey(); $note = required_param('note', PARAM_TEXT); if (trim($note) !== '') { $DB->insert_record('local_cp_notes', (object)['userid'=>$userid,'courseid'=>$courseid,'authorid'=>$USER->id,'notetext'=>$note,'visibility'=>'staff','timecreated'=>time()]); \local_coursepulse\local\audit::record('intervention_note_added',$userid,['courseid'=>$courseid]); } redirect($PAGE->url); }
echo $OUTPUT->header(); echo $OUTPUT->heading(get_string('interventions', 'local_coursepulse'));
echo html_writer::start_tag('form',['method'=>'post']); echo html_writer::empty_tag('input',['type'=>'hidden','name'=>'sesskey','value'=>sesskey()]);
echo html_writer::tag('textarea','',['name'=>'note','required'=>'required','rows'=>4,'maxlength'=>4000]); echo html_writer::empty_tag('input',['type'=>'submit','value'=>get_string('savechanges')]); echo html_writer::end_tag('form');
$table = new html_table(); $table->head = [get_string('time','moodle'), get_string('interventionnote','local_coursepulse'), get_string('author')];
$notes = $DB->get_records('local_cp_notes',['courseid'=>$courseid,'userid'=>$userid],'timecreated DESC'); foreach ($notes as $n) { $author = $DB->get_record('user',['id'=>$n->authorid],'id,firstname,lastname',IGNORE_MISSING); $table->data[] = [userdate($n->timecreated), s($n->notetext), $author ? fullname($author) : get_string('deleteduser','local_coursepulse')]; }
if ($table->data) { echo html_writer::table($table); } echo $OUTPUT->footer();
