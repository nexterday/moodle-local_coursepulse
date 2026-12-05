<?php
require('../../config.php'); require_login(); require_capability('local/coursepulse:manage', context_system::instance());
$PAGE->set_url(new moodle_url('/local/coursepulse/models.php')); $PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('models', 'local_coursepulse')); $PAGE->set_heading(get_string('models', 'local_coursepulse'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey(); $action = required_param('action', PARAM_ALPHA);
    if ($action === 'register') {
        $modelkey = required_param('modelkey', PARAM_ALPHANUMEXT); $version = required_param('version', PARAM_ALPHANUMEXT);
        $outcome = required_param('outcome', PARAM_TEXT); $horizon = required_param('horizon', PARAM_INT);
        $definition = json_decode(required_param('modeljson', PARAM_RAW), true);
        if (!is_array($definition) || empty($definition['weights']) || !is_array($definition['weights']) || $horizon < 1 || $horizon > 365) { throw new invalid_parameter_exception('Model definition or horizon is invalid.'); }
        $now = time(); $id = $DB->insert_record('local_cp_models', (object)['modelkey'=>$modelkey,'version'=>$version,'status'=>'draft','outcome'=>$outcome,'horizondays'=>$horizon,'metricsjson'=>'{}','modeljson'=>json_encode($definition),'createdby'=>(int)$USER->id,'approvedby'=>0,'timecreated'=>$now,'timemodified'=>$now]);
        \local_coursepulse\local\audit::record('model_registered',$id,['modelkey'=>$modelkey,'version'=>$version]);
    } else if ($action === 'approve') {
        $id = required_param('modelid', PARAM_INT); $card = json_decode(required_param('cardjson', PARAM_RAW), true);
        if (!is_array($card)) { throw new invalid_parameter_exception('Model card must be valid JSON.'); }
        \local_coursepulse\local\model_governance::approve($id, $card, (int)$USER->id);
    }
    redirect($PAGE->url);
}
echo $OUTPUT->header(); echo $OUTPUT->heading(get_string('models', 'local_coursepulse'));
echo html_writer::tag('p', get_string('modelwarning', 'local_coursepulse'), ['class'=>'alert alert-warning']);
echo html_writer::tag('h3', get_string('registermodel', 'local_coursepulse'));
echo html_writer::start_tag('form',['method'=>'post']); echo html_writer::empty_tag('input',['type'=>'hidden','name'=>'sesskey','value'=>sesskey()]); echo html_writer::empty_tag('input',['type'=>'hidden','name'=>'action','value'=>'register']);
foreach (['modelkey'=>'Model key','version'=>'Version','outcome'=>'Outcome definition','horizon'=>'Prediction horizon (days)'] as $name=>$label) { echo html_writer::tag('label',$label); echo html_writer::empty_tag('input',['name'=>$name,'required'=>'required']); }
echo html_writer::tag('label',get_string('modeljson', 'local_coursepulse')); echo html_writer::tag('textarea','',['name'=>'modeljson','rows'=>5,'cols'=>80,'required'=>'required']); echo html_writer::empty_tag('input',['type'=>'submit','value'=>get_string('registermodel','local_coursepulse')]); echo html_writer::end_tag('form');
$table = new html_table(); $table->head = ['ID','Model','Version','Status','Outcome','Horizon'];
foreach ($DB->get_records('local_cp_models', [], 'id DESC') as $m) { $table->data[] = [(int)$m->id,s($m->modelkey),s($m->version),s($m->status),s($m->outcome),(int)$m->horizondays]; }
if ($table->data) { echo html_writer::table($table); }
echo html_writer::tag('h3',get_string('approvemodel', 'local_coursepulse'));
echo html_writer::start_tag('form',['method'=>'post']); echo html_writer::empty_tag('input',['type'=>'hidden','name'=>'sesskey','value'=>sesskey()]); echo html_writer::empty_tag('input',['type'=>'hidden','name'=>'action','value'=>'approve']); echo html_writer::tag('label','Model ID'); echo html_writer::empty_tag('input',['type'=>'number','name'=>'modelid','required'=>'required']); echo html_writer::tag('label',get_string('modelcardjson','local_coursepulse')); echo html_writer::tag('textarea','',['name'=>'cardjson','rows'=>10,'cols'=>80,'required'=>'required']); echo html_writer::empty_tag('input',['type'=>'submit','value'=>get_string('approvemodel','local_coursepulse')]); echo html_writer::end_tag('form');
echo $OUTPUT->footer();
