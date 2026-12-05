<?php
defined('MOODLE_INTERNAL') || die();
$tasks = [
 ['classname' => '\\local_coursepulse\\task\\process_queue', 'blocking' => 0, 'minute' => '*/5'],
 ['classname' => '\\local_coursepulse\\task\\calculate_risk', 'blocking' => 0, 'minute' => '15', 'hour' => '2'],
 ['classname' => '\\local_coursepulse\\task\\cleanup', 'blocking' => 0, 'minute' => '45', 'hour' => '3'],
 ['classname' => '\\local_coursepulse\\task\\diagnostics', 'blocking' => 0, 'minute' => '*/30'],
 ['classname' => '\\local_coursepulse\\task\\run_predictions', 'blocking' => 0, 'minute' => '30', 'hour' => '3'],
];
