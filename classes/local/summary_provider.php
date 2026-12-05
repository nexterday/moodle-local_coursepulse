<?php
namespace local_coursepulse\local;
defined('MOODLE_INTERNAL') || die();
/** Provider implementations must process only aggregated, de-identified data. */
interface summary_provider { public function summarize(array $courseaggregates): string; }
