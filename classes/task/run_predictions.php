<?php
namespace local_coursepulse\task;
defined('MOODLE_INTERNAL') || die();

class run_predictions extends \core\task\scheduled_task {
    public function get_name(): string { return get_string('taskpredictions', 'local_coursepulse'); }

    public function execute(): void {
        global $DB;
        if (!get_config('local_coursepulse', 'allowmodelpredictions')) { return; }
        $models = $DB->get_records('local_cp_models', ['status' => 'approved']);
        foreach ($models as $model) {
            $card = json_decode($model->metricsjson, true) ?: [];
            if (!\local_coursepulse\local\analytics::validate_model_card($card)['valid']) { continue; }
            $definition = json_decode($model->modeljson, true) ?: [];
            if (empty($definition['weights']) || !is_array($definition['weights'])) { continue; }
            $activities = $DB->get_records_select('local_cp_activity', 'courseid > 1');
            foreach ($activities as $activity) {
                $daystart = (int)(floor(time() / DAYSECS) * DAYSECS);
                if ($DB->record_exists_select('local_cp_predictions',
                        'modelid = :modelid AND userid = :userid AND courseid = :courseid AND timecreated >= :since',
                        ['modelid' => $model->id, 'userid' => $activity->userid, 'courseid' => $activity->courseid, 'since' => $daystart])) {
                    continue;
                }
                $daysinactive = max(0, (time() - (int)$activity->lastseen) / DAYSECS);
                $cutoff = time() - max(1, (int)$model->horizondays) * DAYSECS;
                $buckets = $DB->get_records_select('local_cp_buckets',
                    'userid = :userid AND courseid = :courseid AND bucketstart >= :cutoff',
                    ['userid' => $activity->userid, 'courseid' => $activity->courseid, 'cutoff' => $cutoff]);
                $events = 0; $weeks = [];
                foreach ($buckets as $bucket) {
                    $events += (int)$bucket->eventcount;
                    $weeks[(int)floor($bucket->bucketstart / (7 * DAYSECS))] = true;
                }
                $features = ['inactivity_days' => $daysinactive, 'event_count' => $events,
                    'engagement_score' => \local_coursepulse\local\analytics::engagement_score($events, (int)$daysinactive, count($weeks), (int)$model->horizondays)];
                $probability = \local_coursepulse\local\prediction_engine::predict($features, $definition);
                $DB->insert_record('local_cp_predictions', (object)['modelid' => $model->id, 'userid' => $activity->userid,
                    'courseid' => $activity->courseid, 'probability' => $probability,
                    'explanation' => json_encode(['features' => $features, 'modelkey' => $model->modelkey, 'version' => $model->version,
                        'outcome' => $model->outcome, 'horizon_days' => $model->horizondays, 'human_review_required' => true]), 'timecreated' => time()]);
            }
        }
    }
}
