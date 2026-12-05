<?php
require('../../config.php');
require_login();
require_capability('local/coursepulse:manage', context_system::instance());
$PAGE->set_url(new moodle_url('/local/coursepulse/rules.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('rules', 'local_coursepulse'));
$PAGE->set_heading(get_string('rules', 'local_coursepulse'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    $action = required_param('action', PARAM_ALPHA);
    if ($action === 'toggle') {
        $id = required_param('id', PARAM_INT);
        $rule = $DB->get_record('local_cp_rules', ['id' => $id], '*', MUST_EXIST);
        $rule->enabled = $rule->enabled ? 0 : 1;
        $rule->timemodified = time();
        $DB->update_record('local_cp_rules', $rule);
        \local_coursepulse\local\audit::record('alert_rule_toggled', $id, ['enabled' => $rule->enabled]);
        redirect($PAGE->url);
    }
    if ($action === 'create') {
        $name = required_param('name', PARAM_TEXT);
        $threshold = required_param('threshold', PARAM_FLOAT);
        $ruletype = required_param('ruletype', PARAM_ALPHA);
        $window = required_param('windowdays', PARAM_INT);
        $severity = required_param('severity', PARAM_ALPHA);
        $enabled = optional_param('enabled', 0, PARAM_BOOL);
        if ($threshold < 0 || $threshold > 100 || $window < 1 || $window > 365 ||
                !in_array($severity, ['low', 'medium', 'high'], true) ||
                !in_array($ruletype, ['inactivity', 'low_events', 'low_engagement'], true)) {
            throw new invalid_parameter_exception('Invalid rule parameters.');
        }
        $now = time();
        $id = $DB->insert_record('local_cp_rules', (object)[
            'name' => $name, 'enabled' => $enabled, 'ruletype' => $ruletype, 'threshold' => $threshold,
            'windowdays' => $window, 'severity' => $severity, 'configjson' => '{}',
            'timecreated' => $now, 'timemodified' => $now,
        ]);
        \local_coursepulse\local\audit::record('alert_rule_created', $id, ['name' => $name, 'threshold' => $threshold, 'type' => $ruletype]);
        redirect($PAGE->url);
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('rules', 'local_coursepulse'));
echo html_writer::start_tag('form', ['method' => 'post']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'create']);
echo html_writer::tag('label', get_string('rulename', 'local_coursepulse'));
echo html_writer::empty_tag('input', ['name' => 'name', 'required' => 'required', 'maxlength' => 120]);
echo html_writer::tag('label', get_string('ruletype', 'local_coursepulse'));
echo html_writer::select(['inactivity' => 'Inactivity', 'low_events' => 'Low event volume', 'low_engagement' => 'Low engagement score'], 'ruletype', 'inactivity');
echo html_writer::tag('label', get_string('threshold', 'local_coursepulse'));
echo html_writer::empty_tag('input', ['type' => 'number', 'name' => 'threshold', 'min' => 0, 'max' => 100, 'value' => 65, 'required' => 'required']);
echo html_writer::tag('label', get_string('windowdays', 'local_coursepulse'));
echo html_writer::empty_tag('input', ['type' => 'number', 'name' => 'windowdays', 'min' => 1, 'max' => 365, 'value' => 14]);
echo html_writer::tag('label', get_string('severity', 'local_coursepulse'));
echo html_writer::select(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'], 'severity', 'medium');
echo html_writer::tag('label', html_writer::checkbox('enabled', 1, true, get_string('enabled', 'local_coursepulse')));
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('savechanges')]);
echo html_writer::end_tag('form');
$table = new html_table();
$table->head = [get_string('rulename', 'local_coursepulse'), get_string('ruletype', 'local_coursepulse'), get_string('enabled', 'local_coursepulse'), get_string('threshold', 'local_coursepulse'), get_string('windowdays', 'local_coursepulse'), get_string('severity', 'local_coursepulse'), get_string('action')];
foreach ($DB->get_records('local_cp_rules', [], 'id DESC') as $rule) {
    $toggle = html_writer::start_tag('form', ['method' => 'post']);
    $toggle .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    $toggle .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'toggle']);
    $toggle .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $rule->id]);
    $toggle .= html_writer::empty_tag('input', ['type' => 'submit', 'value' => $rule->enabled ? get_string('disable') : get_string('enable')]);
    $toggle .= html_writer::end_tag('form');
    $table->data[] = [s($rule->name), s($rule->ruletype), $rule->enabled ? get_string('yes') : get_string('no'), (float)$rule->threshold, (int)$rule->windowdays, s($rule->severity), $toggle];
}
if ($table->data) { echo html_writer::table($table); }
echo $OUTPUT->footer();
