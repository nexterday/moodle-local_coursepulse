<?php
namespace local_coursepulse\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    public static function get_metadata(collection $items): collection {
        $items->add_database_table('local_cp_queue', ['userid' => 'privacy:metadata:local_cp_queue:userid', 'payload' => 'privacy:metadata:local_cp_queue:payload'], 'privacy:metadata:local_cp_queue');
        $items->add_database_table('local_cp_deadletter', ['userid' => 'privacy:metadata:local_cp_queue:userid', 'payload' => 'privacy:metadata:local_cp_queue:payload'], 'privacy:metadata:local_cp_queue');
        $items->add_database_table('local_cp_eventstore', ['userid' => 'privacy:metadata:local_cp_queue:userid', 'payload' => 'privacy:metadata:local_cp_queue:payload'], 'privacy:metadata:local_cp_queue');
        $items->add_database_table('local_cp_activity', ['userid' => 'privacy:metadata:local_cp_activity:userid'], 'privacy:metadata:local_cp_activity');
        $items->add_database_table('local_cp_buckets', ['userid' => 'privacy:metadata:local_cp_activity:userid'], 'privacy:metadata:local_cp_activity');
        $items->add_database_table('local_cp_alerts', ['userid' => 'privacy:metadata:local_cp_alerts:userid'], 'privacy:metadata:local_cp_alerts');
        $items->add_database_table('local_cp_notes', ['userid' => 'privacy:metadata:local_cp_alerts:userid', 'authorid' => 'privacy:metadata:local_cp_audit:actorid'], 'privacy:metadata:local_cp_alerts');
        $items->add_database_table('local_cp_models', ['createdby' => 'privacy:metadata:local_cp_audit:actorid', 'approvedby' => 'privacy:metadata:local_cp_audit:actorid'], 'privacy:metadata:local_cp_audit');
        $items->add_database_table('local_cp_predictions', ['userid' => 'privacy:metadata:local_cp_alerts:userid'], 'privacy:metadata:local_cp_alerts');
        $items->add_database_table('local_cp_audit', ['actorid' => 'privacy:metadata:local_cp_audit:actorid'], 'privacy:metadata:local_cp_audit');
        $items->add_external_location_link('externalanalytics', 'privacy:metadata:external');
        return $items;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $sql = "SELECT ctx.id FROM {context} ctx
            JOIN {course} c ON c.id = ctx.instanceid AND ctx.contextlevel = :level
            WHERE EXISTS (SELECT 1 FROM {local_cp_queue} q WHERE q.courseid = c.id AND q.userid = :uid1)
            OR EXISTS (SELECT 1 FROM {local_cp_deadletter} dl WHERE dl.courseid = c.id AND dl.userid = :uid9)
            OR EXISTS (SELECT 1 FROM {local_cp_alerts} a WHERE a.courseid = c.id AND a.userid = :uid2)
            OR EXISTS (SELECT 1 FROM {local_cp_activity} ac WHERE ac.courseid = c.id AND ac.userid = :uid3)
            OR EXISTS (SELECT 1 FROM {local_cp_buckets} b WHERE b.courseid = c.id AND b.userid = :uid4)
            OR EXISTS (SELECT 1 FROM {local_cp_notes} n WHERE n.courseid = c.id AND (n.userid = :uid5 OR n.authorid = :uid6))
            OR EXISTS (SELECT 1 FROM {local_cp_predictions} p WHERE p.courseid = c.id AND p.userid = :uid7)";
        $list->add_from_sql($sql, ['level' => CONTEXT_COURSE, 'uid1' => $userid, 'uid2' => $userid, 'uid3' => $userid, 'uid4' => $userid, 'uid5' => $userid, 'uid6' => $userid, 'uid7' => $userid, 'uid9' => $userid]);
        global $DB;
        if ($DB->record_exists('local_cp_audit', ['actorid' => $userid]) || $DB->record_exists('local_cp_models', ['createdby' => $userid]) || $DB->record_exists('local_cp_models', ['approvedby' => $userid])) { $list->add_context(\context_system::instance()); }
        return $list;
    }

    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_SYSTEM) {
                $systemdata = ['audit' => array_values($DB->get_records('local_cp_audit', ['actorid' => $userid])), 'models_created' => array_values($DB->get_records('local_cp_models', ['createdby' => $userid])), 'models_approved' => array_values($DB->get_records('local_cp_models', ['approvedby' => $userid]))];
                writer::with_context($context)->export_data([], (object)$systemdata);
                continue;
            }
            $courseid = $context->instanceid;
            $data = [
                'queue' => array_values($DB->get_records('local_cp_queue', ['userid' => $userid, 'courseid' => $courseid])),
                'eventstore' => array_values($DB->get_records('local_cp_eventstore', ['userid' => $userid, 'courseid' => $courseid])),
                'deadletter' => array_values($DB->get_records('local_cp_deadletter', ['userid' => $userid, 'courseid' => $courseid])),
                'activity' => array_values($DB->get_records('local_cp_activity', ['userid' => $userid, 'courseid' => $courseid])),
                'buckets' => array_values($DB->get_records('local_cp_buckets', ['userid' => $userid, 'courseid' => $courseid])),
                'alerts' => array_values($DB->get_records('local_cp_alerts', ['userid' => $userid, 'courseid' => $courseid])),
                'intervention_notes_about_user' => array_values($DB->get_records('local_cp_notes', ['userid' => $userid, 'courseid' => $courseid])),
                'intervention_notes_authored_by_user' => array_values($DB->get_records('local_cp_notes', ['authorid' => $userid, 'courseid' => $courseid])),
                'predictions' => array_values($DB->get_records('local_cp_predictions', ['userid' => $userid, 'courseid' => $courseid])),
            ];
            writer::with_context($context)->export_data([], (object)$data);
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_cp_audit');
            $DB->set_field('local_cp_models', 'createdby', 0, []);
            $DB->set_field('local_cp_models', 'approvedby', 0, []);
            return;
        }
        if ($context->contextlevel !== CONTEXT_COURSE) { return; }
        $courseid = $context->instanceid;
        foreach (['local_cp_queue', 'local_cp_eventstore', 'local_cp_deadletter', 'local_cp_alerts', 'local_cp_activity', 'local_cp_buckets', 'local_cp_notes', 'local_cp_predictions'] as $table) {
            $DB->delete_records($table, ['courseid' => $courseid]);
        }
    }

    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_SYSTEM) {
                $DB->delete_records('local_cp_audit', ['actorid' => $userid]);
                $DB->set_field('local_cp_models', 'createdby', 0, ['createdby' => $userid]);
                $DB->set_field('local_cp_models', 'approvedby', 0, ['approvedby' => $userid]);
                continue;
            }
            $courseid = $context->instanceid;
            foreach (['local_cp_queue', 'local_cp_eventstore', 'local_cp_deadletter', 'local_cp_alerts', 'local_cp_activity', 'local_cp_buckets', 'local_cp_predictions'] as $table) {
                $DB->delete_records($table, ['userid' => $userid, 'courseid' => $courseid]);
            }
            $DB->delete_records('local_cp_notes', ['userid' => $userid, 'courseid' => $courseid]);
            // Preserve the intervention note for its learner, but remove the author's identity.
            $DB->set_field('local_cp_notes', 'authorid', 0, ['authorid' => $userid, 'courseid' => $courseid]);
        }
    }

    public static function get_users_in_context(userlist $userlist): void {
        global $DB;
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM) {
            $sql = "SELECT actorid AS userid FROM {local_cp_audit} UNION SELECT createdby AS userid FROM {local_cp_models} WHERE createdby > 0 UNION SELECT approvedby AS userid FROM {local_cp_models} WHERE approvedby > 0";
            $userlist->add_from_sql('userid', $sql, []);
            return;
        }
        if ($userlist->get_context()->contextlevel !== CONTEXT_COURSE) { return; }
        $courseid = $userlist->get_context()->instanceid;
        $sql = "SELECT userid FROM {local_cp_queue} WHERE courseid = :c1
            UNION SELECT userid FROM {local_cp_eventstore} WHERE courseid = :c9
            UNION SELECT userid FROM {local_cp_deadletter} WHERE courseid = :c2
            UNION SELECT userid FROM {local_cp_alerts} WHERE courseid = :c3
            UNION SELECT userid FROM {local_cp_activity} WHERE courseid = :c4
            UNION SELECT userid FROM {local_cp_buckets} WHERE courseid = :c5
            UNION SELECT userid FROM {local_cp_notes} WHERE courseid = :c6
            UNION SELECT authorid AS userid FROM {local_cp_notes} WHERE courseid = :c7
            UNION SELECT userid FROM {local_cp_predictions} WHERE courseid = :c8";
        $params = []; for ($i = 1; $i <= 9; $i++) { $params['c' . $i] = $courseid; }
        $userlist->add_from_sql('userid', $sql, $params);
    }

    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM) {
            foreach ($userlist->get_userids() as $userid) {
                $DB->delete_records('local_cp_audit', ['actorid' => $userid]);
                $DB->set_field('local_cp_models', 'createdby', 0, ['createdby' => $userid]);
                $DB->set_field('local_cp_models', 'approvedby', 0, ['approvedby' => $userid]);
            }
            return;
        }
        $courseid = $userlist->get_context()->instanceid;
        foreach ($userlist->get_userids() as $userid) {
            foreach (['local_cp_queue', 'local_cp_eventstore', 'local_cp_deadletter', 'local_cp_alerts', 'local_cp_activity', 'local_cp_buckets', 'local_cp_predictions'] as $table) {
                $DB->delete_records($table, ['courseid' => $courseid, 'userid' => $userid]);
            }
            $DB->delete_records('local_cp_notes', ['courseid' => $courseid, 'userid' => $userid]);
            $DB->set_field('local_cp_notes', 'authorid', 0, ['courseid' => $courseid, 'authorid' => $userid]);
        }
    }
}
