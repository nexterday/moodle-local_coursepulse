<?php
namespace local_coursepulse\local;

defined('MOODLE_INTERNAL') || die();

interface adapter {
    /** Persist a batch of normalised event records. Throw on failure for retry. */
    public function write(array $events): void;
    public function healthcheck(): array;
}
