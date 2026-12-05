<?php
require('../../config.php'); require_login(); require_capability('local/coursepulse:manage', context_system::instance());
$PAGE->set_url(new moodle_url('/local/coursepulse/deadletter.php')); $PAGE->set_context(context_system::instance()); $PAGE->set_title(get_string('deadletter','local_coursepulse')); $PAGE->set_heading(get_string('deadletter','local_coursepulse'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey(); $id = required_param('id', PARAM_INT); $item = $DB->get_record('local_cp_deadletter', ['id'=>$id], '*', MUST_EXIST); $now = time();
    $DB->insert_record('local_cp_queue', (object)['eventname'=>$item->eventname,'component'=>$item->component,'courseid'=>$item->courseid,'userid'=>$item->userid,'eventtime'=>$item->eventtime,'payload'=>$item->payload,'status'=>'pending','attempts'=>0,'nextrun'=>$now,'timecreated'=>$now,'timemodified'=>$now,'lasterror'=>null,'eventkey'=>hash('sha256',$item->eventkey.'|replay|'.$now)]);
    $DB->delete_records('local_cp_deadletter',['id'=>$id]); \local_coursepulse\local\audit::record('deadletter_replayed',$id); redirect($PAGE->url);
}
echo $OUTPUT->header(); echo $OUTPUT->heading(get_string('deadletter','local_coursepulse'));
$table = new html_table(); $table->head = ['ID','Event','Course','Attempts','Last error','Action'];
foreach ($DB->get_records('local_cp_deadletter', [], 'timecreated DESC', '*', 0, 200) as $item) {
    $form = html_writer::start_tag('form',['method'=>'post']); $form .= html_writer::empty_tag('input',['type'=>'hidden','name'=>'sesskey','value'=>sesskey()]); $form .= html_writer::empty_tag('input',['type'=>'hidden','name'=>'id','value'=>$item->id]); $form .= html_writer::empty_tag('input',['type'=>'submit','value'=>get_string('replay','local_coursepulse')]); $form .= html_writer::end_tag('form');
    $table->data[] = [(int)$item->id,s($item->eventname),(int)$item->courseid,(int)$item->attempts,s($item->lasterror),$form];
}
if ($table->data) { echo html_writer::table($table); } else { echo $OUTPUT->notification(get_string('nodeadletters','local_coursepulse'),'notifymessage'); } echo $OUTPUT->footer();
