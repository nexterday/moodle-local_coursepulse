<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_local_coursepulse_upgrade(int $oldversion): bool {
    global $DB;
    $dbman = $DB->get_manager();
    if ($oldversion < 2026120500) {
        $queue = new xmldb_table('local_cp_queue');
        $field = new xmldb_field('eventkey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, '', 'lasterror');
        if ($dbman->table_exists($queue) && !$dbman->field_exists($queue, $field)) { $dbman->add_field($queue, $field); }
        if ($dbman->table_exists($queue)) {
            // Backfill unique keys before creating the unique index on legacy rows.
            $legacy = $DB->get_records('local_cp_queue', ['eventkey' => '']);
            foreach ($legacy as $row) { $row->eventkey = hash('sha256', 'legacy|' . $row->id . '|' . $row->eventname . '|' . $row->eventtime); $DB->update_record('local_cp_queue', $row); }
            $idx = new xmldb_index('eventkey_uix', XMLDB_INDEX_UNIQUE, ['eventkey']);
            if (!$dbman->index_exists($queue, $idx)) { $dbman->add_index($queue, $idx); }
        }
        $eventstore = new xmldb_table('local_cp_eventstore');
        $field = new xmldb_field('eventkey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, '');
        if ($dbman->table_exists($eventstore) && !$dbman->field_exists($eventstore, $field)) { $dbman->add_field($eventstore, $field); }
        if ($dbman->table_exists($eventstore)) {
            $legacy = $DB->get_records('local_cp_eventstore', ['eventkey' => '']);
            foreach ($legacy as $row) { $row->eventkey = hash('sha256', 'legacy-eventstore|' . $row->id); $DB->update_record('local_cp_eventstore', $row); }
            $idx = new xmldb_index('eventkey_uix', XMLDB_INDEX_UNIQUE, ['eventkey']);
            if (!$dbman->index_exists($eventstore, $idx)) { $dbman->add_index($eventstore, $idx); }
        }
        $alert = new xmldb_table('local_cp_alerts');
        $field = new xmldb_field('ruleid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'status');
        if ($dbman->table_exists($alert) && !$dbman->field_exists($alert, $field)) { $dbman->add_field($alert, $field); }
        $tables = [];
        $tables[] = ['local_cp_deadletter', [['id', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, XMLDB_SEQUENCE], ['queueid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['eventkey', XMLDB_TYPE_CHAR, '64', XMLDB_NOTNULL], ['eventname', XMLDB_TYPE_CHAR, '255', XMLDB_NOTNULL], ['component', XMLDB_TYPE_CHAR, '100', XMLDB_NOTNULL], ['courseid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['userid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['eventtime', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['payload', XMLDB_TYPE_TEXT, null, XMLDB_NOTNULL], ['attempts', XMLDB_TYPE_INTEGER, '6', XMLDB_NOTNULL], ['lasterror', XMLDB_TYPE_TEXT, null, XMLDB_NOTNULL], ['timecreated', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL]], ['eventkey_uix' => [XMLDB_INDEX_UNIQUE, ['eventkey']]]];
        $tables[] = ['local_cp_buckets', [['id', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, XMLDB_SEQUENCE], ['userid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['courseid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['bucketstart', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['eventcount', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL]], ['user_course_bucket_uix' => [XMLDB_INDEX_UNIQUE, ['userid','courseid','bucketstart']]]];
        $tables[] = ['local_cp_rules', [['id', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, XMLDB_SEQUENCE], ['name', XMLDB_TYPE_CHAR, '120', XMLDB_NOTNULL], ['enabled', XMLDB_TYPE_INTEGER, '1', XMLDB_NOTNULL], ['ruletype', XMLDB_TYPE_CHAR, '40', XMLDB_NOTNULL], ['threshold', XMLDB_TYPE_NUMBER, '10,2', XMLDB_NOTNULL], ['windowdays', XMLDB_TYPE_INTEGER, '4', XMLDB_NOTNULL], ['severity', XMLDB_TYPE_CHAR, '20', XMLDB_NOTNULL], ['configjson', XMLDB_TYPE_TEXT, null, XMLDB_NOTNULL], ['timecreated', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['timemodified', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL]], []];
        $tables[] = ['local_cp_notes', [['id', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, XMLDB_SEQUENCE], ['userid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['courseid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['authorid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['notetext', XMLDB_TYPE_TEXT, null, XMLDB_NOTNULL], ['visibility', XMLDB_TYPE_CHAR, '20', XMLDB_NOTNULL], ['timecreated', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL]], []];
        $tables[] = ['local_cp_models', [['id', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, XMLDB_SEQUENCE], ['modelkey', XMLDB_TYPE_CHAR, '100', XMLDB_NOTNULL], ['version', XMLDB_TYPE_CHAR, '40', XMLDB_NOTNULL], ['status', XMLDB_TYPE_CHAR, '20', XMLDB_NOTNULL], ['outcome', XMLDB_TYPE_CHAR, '120', XMLDB_NOTNULL], ['horizondays', XMLDB_TYPE_INTEGER, '4', XMLDB_NOTNULL], ['metricsjson', XMLDB_TYPE_TEXT, null, XMLDB_NOTNULL], ['modeljson', XMLDB_TYPE_TEXT, null, XMLDB_NOTNULL], ['createdby', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['approvedby', XMLDB_TYPE_INTEGER, '10', null], ['timecreated', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['timemodified', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL]], ['modelkey_version_uix' => [XMLDB_INDEX_UNIQUE, ['modelkey','version']]]];
        $tables[] = ['local_cp_predictions', [['id', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, XMLDB_SEQUENCE], ['modelid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['userid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['courseid', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL], ['probability', XMLDB_TYPE_NUMBER, '5,4', XMLDB_NOTNULL], ['explanation', XMLDB_TYPE_TEXT, null, XMLDB_NOTNULL], ['timecreated', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL]], []];
        $deadtable = new xmldb_table('local_cp_deadletter');
        foreach ([new xmldb_field('component', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, 'core'), new xmldb_field('eventtime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0')] as $df) {
            if ($dbman->table_exists($deadtable) && !$dbman->field_exists($deadtable, $df)) { $dbman->add_field($deadtable, $df); }
        }
        $modeltable = new xmldb_table('local_cp_models');
        $createdby = new xmldb_field('createdby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'approvedby');
        if ($dbman->table_exists($modeltable) && !$dbman->field_exists($modeltable, $createdby)) { $dbman->add_field($modeltable, $createdby); }
        foreach ($tables as [$name, $fields, $indexes]) {
            $table = new xmldb_table($name);
            if (!$dbman->table_exists($table)) {
                foreach ($fields as $f) { $table->add_field($f[0], $f[1], $f[2], null, $f[3], $f[4] ?? null); }
                $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
                foreach ($indexes as $iname => $spec) { $table->add_index($iname, $spec[0], $spec[1]); }
                $dbman->create_table($table);
            }
        }
        upgrade_plugin_savepoint(true, 2026120500, 'local', 'coursepulse');
    }
    return true;
}
