<?php
require('../../config.php'); require_login(); require_capability('local/coursepulse:manage', context_system::instance());
$PAGE->set_url(new moodle_url('/local/coursepulse/diagnostics.php')); $PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('diagnostics', 'local_coursepulse')); $PAGE->set_heading(get_string('diagnostics', 'local_coursepulse'));
echo $OUTPUT->header(); global $DB;
$adapter = null; $health = ['ok' => false, 'error' => 'Adapter not checked'];
try { $adapter = \local_coursepulse\local\adapter_factory::make(); $health = $adapter->healthcheck(); } catch (\Throwable $e) { $health = ['ok' => false, 'error' => $e->getMessage()]; }
$rows = [['Adapter', s((string)($health['backend'] ?? get_config('local_coursepulse', 'adapter')))], ['Configuration', !empty($health['ok']) ? get_string('yes') : get_string('no')], ['Pending queue', $DB->count_records('local_cp_queue', ['status'=>'pending'])], ['Dead-letter', $DB->count_records('local_cp_deadletter')], ['Feature buckets', $DB->count_records('local_cp_buckets')], ['Open alerts', $DB->count_records('local_cp_alerts', ['status'=>'open'])], ['PHP PDO_PGSQL', extension_loaded('pdo_pgsql') ? get_string('yes') : get_string('no')], ['PHP PDO_MYSQL', extension_loaded('pdo_mysql') ? get_string('yes') : get_string('no')], ['cURL', function_exists('curl_init') ? get_string('yes') : get_string('no')]];
$t = new html_table(); $t->head = ['Check', 'Result']; $t->data = $rows; echo html_writer::table($t);
if (!empty($health['error'])) { echo $OUTPUT->notification(s($health['error']), 'notifyproblem'); }
echo $OUTPUT->footer();
