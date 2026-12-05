<?php
namespace local_coursepulse\task;
defined('MOODLE_INTERNAL') || die();

class calculate_risk extends \core\task\scheduled_task {
    public function get_name(): string { return get_string('taskrisk', 'local_coursepulse'); }

    public function execute(): void {
        global $DB;
        if (!get_config('local_coursepulse', 'alerts_enabled')) { return; }
        $now = time();
        $rules = $DB->get_records('local_cp_rules', ['enabled' => 1]);
        $hasrules = $DB->count_records('local_cp_rules') > 0;
        if ($hasrules) {
            $disabled = $DB->get_records('local_cp_rules', ['enabled' => 0]);
            foreach ($disabled as $disabledrule) { $DB->execute('UPDATE {local_cp_alerts} SET status = :resolved, timemodified = :now WHERE ruleid = :ruleid AND status = :open', ['resolved' => 'resolved', 'now' => $now, 'ruleid' => $disabledrule->id, 'open' => 'open']); }
        }
        if (!$rules && $hasrules) { return; }
        if (!$rules) {
            $rules = [(object)['id' => 0, 'ruletype' => 'inactivity', 'threshold' => (int)(get_config('local_coursepulse', 'risk_threshold') ?: 65),
                'windowdays' => 14, 'severity' => 'medium', 'name' => 'Default inactivity rule']];
        }
        $activities = $DB->get_records_select('local_cp_activity', 'courseid > 1');
        foreach ($activities as $activity) {
            $daysinactive = (int)floor(max(0, $now - (int)$activity->lastseen) / DAYSECS);
            foreach ($rules as $rule) {
                $window = max(1, (int)$rule->windowdays);
                $cutoff = $now - $window * DAYSECS;
                $buckets = $DB->get_records_select('local_cp_buckets',
                    'userid = :userid AND courseid = :courseid AND bucketstart >= :cutoff',
                    ['userid' => $activity->userid, 'courseid' => $activity->courseid, 'cutoff' => $cutoff]);
                $windowevents = 0;
                $weeks = [];
                foreach ($buckets as $bucket) {
                    $windowevents += (int)$bucket->eventcount;
                    $weeks[(int)floor($bucket->bucketstart / (7 * DAYSECS))] = true;
                }
                $engagement = \local_coursepulse\local\analytics::engagement_score($windowevents, $daysinactive, count($weeks), $window);
                $type = $rule->ruletype;
                $trigger = false;
                $score = 0;
                if ($type === 'inactivity') {
                    $score = \local_coursepulse\local\analytics::inactivity_score($daysinactive, $window);
                    $trigger = $score >= (float)$rule->threshold;
                } else if ($type === 'low_events') {
                    $trigger = $windowevents < (float)$rule->threshold;
                    $score = (int)max(0, min(100, round(100 * (1 - ($windowevents / max(1, (float)$rule->threshold))))));
                } else if ($type === 'low_engagement') {
                    $score = 100 - $engagement;
                    $trigger = $engagement <= (float)$rule->threshold;
                }
                $alerttype = $type . '_' . (int)$rule->id;
                $existing = $DB->get_record('local_cp_alerts', ['userid' => $activity->userid, 'courseid' => $activity->courseid,
                    'alerttype' => $alerttype, 'status' => 'open']);
                if (!$trigger) {
                    if ($existing) {
                        $existing->status = 'resolved';
                        $existing->timemodified = $now;
                        $DB->update_record('local_cp_alerts', $existing);
                    }
                    continue;
                }
                $details = json_encode(['basis' => $type, 'days_inactive' => $daysinactive, 'events_in_window' => $windowevents,
                    'active_weeks' => count($weeks), 'engagement_score' => $engagement, 'score' => $score, 'window_days' => $window,
                    'rule' => $rule->name, 'model' => 'transparent_heuristic_not_validated_prediction',
                    'caution' => 'Decision support only; contact learner and review context.']);
                if ($existing) {
                    $existing->score = $score; $existing->severity = $rule->severity; $existing->details = $details;
                    $existing->ruleid = $rule->id; $existing->timemodified = $now; $DB->update_record('local_cp_alerts', $existing);
                } else {
                    $DB->insert_record('local_cp_alerts', (object)['userid' => $activity->userid, 'courseid' => $activity->courseid,
                        'alerttype' => $alerttype, 'severity' => $rule->severity, 'score' => $score, 'details' => $details,
                        'status' => 'open', 'ruleid' => $rule->id, 'timecreated' => $now, 'timemodified' => $now]);
                }
            }
        }
    }
}
