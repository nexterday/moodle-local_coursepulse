<?php
namespace local_coursepulse;
defined('MOODLE_INTERNAL') || die();
class adapter_contract_test extends \advanced_testcase {
    public function test_all_adapters_implement_contract(): void {
        $classes = [
            \local_coursepulse\local\moodle_adapter::class,
            \local_coursepulse\local\postgresql_adapter::class,
            \local_coursepulse\local\mysql_adapter::class,
            \local_coursepulse\local\http_adapter::class,
        ];
        foreach ($classes as $classname) {
            $this->assertTrue(is_subclass_of($classname, \local_coursepulse\local\adapter::class), $classname);
            $this->assertTrue(method_exists($classname, 'write'));
            $this->assertTrue(method_exists($classname, 'healthcheck'));
        }
    }
}
