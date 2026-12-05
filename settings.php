<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_coursepulse', get_string('pluginname', 'local_coursepulse'));
    $ADMIN->add('localplugins', $settings);
    $ADMIN->add('localplugins', new admin_externalpage('local_coursepulse_rules', get_string('rules', 'local_coursepulse'), new moodle_url('/local/coursepulse/rules.php'), 'local/coursepulse:manage'));
    $ADMIN->add('localplugins', new admin_externalpage('local_coursepulse_models', get_string('models', 'local_coursepulse'), new moodle_url('/local/coursepulse/models.php'), 'local/coursepulse:manage'));
    $ADMIN->add('localplugins', new admin_externalpage('local_coursepulse_deadletter', get_string('deadletter', 'local_coursepulse'), new moodle_url('/local/coursepulse/deadletter.php'), 'local/coursepulse:manage'));
    $ADMIN->add('localplugins', new admin_externalpage('local_coursepulse_diagnostics', get_string('diagnostics', 'local_coursepulse'), new moodle_url('/local/coursepulse/diagnostics.php'), 'local/coursepulse:manage'));

    $settings->add(new admin_setting_configcheckbox('local_coursepulse/enabled',
        get_string('enabled', 'local_coursepulse'), get_string('enabled_desc', 'local_coursepulse'), 0));

    $settings->add(new admin_setting_configselect('local_coursepulse/adapter',
        get_string('adapter', 'local_coursepulse'), get_string('adapter_desc', 'local_coursepulse'),
        'postgresql', [
            'postgresql' => 'PostgreSQL (recommended default)',
            'mysql' => 'External MySQL / MariaDB (PDO_MYSQL)',
            'moodle' => 'Moodle database (MySQL/MariaDB/PostgreSQL)',
            'clickhouse' => 'ClickHouse HTTP interface',
            'opensearch' => 'OpenSearch REST API',
            'mongodb_gateway' => 'MongoDB-compatible HTTPS gateway',
            'kafka_rest' => 'Kafka REST Proxy (HTTPS gateway)',
        ]));

    $settings->add(new admin_setting_configtext('local_coursepulse/endpoint',
        get_string('endpoint', 'local_coursepulse'), get_string('endpoint_desc', 'local_coursepulse'), '', PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configtext('local_coursepulse/dbname',
        get_string('dbname', 'local_coursepulse'), get_string('dbname_desc', 'local_coursepulse'), 'coursepulse', PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configtext('local_coursepulse/sslca', get_string('sslca', 'local_coursepulse'), get_string('sslca_desc', 'local_coursepulse'), '', PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configtext('local_coursepulse/dbuser',
        get_string('dbuser', 'local_coursepulse'), '', '', PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configpasswordunmask('local_coursepulse/dbpass',
        get_string('dbpass', 'local_coursepulse'), '', ''));
    $settings->add(new admin_setting_configtext('local_coursepulse/batchsize',
        get_string('batchsize', 'local_coursepulse'), '', 200, PARAM_INT));
    $settings->add(new admin_setting_configcheckbox('local_coursepulse/pseudonymise',
        get_string('pseudonymise', 'local_coursepulse'), get_string('pseudonymise_desc', 'local_coursepulse'), 1));
    $settings->add(new admin_setting_configcheckbox('local_coursepulse/ai_enabled',
        get_string('ai_enabled', 'local_coursepulse'), get_string('ai_enabled_desc', 'local_coursepulse'), 0));
    $settings->add(new admin_setting_configtext('local_coursepulse/retentiondays',
        get_string('retentiondays', 'local_coursepulse'), '', 180, PARAM_INT));
    $settings->add(new admin_setting_configcheckbox('local_coursepulse/alerts_enabled',
        get_string('alerts_enabled', 'local_coursepulse'), '', 1));
    $settings->add(new admin_setting_configtext('local_coursepulse/risk_threshold', get_string('risk_threshold', 'local_coursepulse'), '', 65, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_coursepulse/maxqueue', get_string('maxqueue', 'local_coursepulse'), get_string('maxqueue_desc', 'local_coursepulse'), 100000, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_coursepulse/maxattempts', get_string('maxattempts', 'local_coursepulse'), '', 8, PARAM_INT));
    $settings->add(new admin_setting_configtext('local_coursepulse/ai_provider_class', get_string('ai_provider_class', 'local_coursepulse'), get_string('ai_provider_class_desc', 'local_coursepulse'), '', PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configcheckbox('local_coursepulse/ai_consent_confirmed', get_string('ai_consent_confirmed', 'local_coursepulse'), '', 0));
    $settings->add(new admin_setting_configcheckbox('local_coursepulse/ai_dpa_approved', get_string('ai_dpa_approved', 'local_coursepulse'), '', 0));
    $settings->add(new admin_setting_configcheckbox('local_coursepulse/ai_region_approved', get_string('ai_region_approved', 'local_coursepulse'), '', 0));
    $settings->add(new admin_setting_configcheckbox('local_coursepulse/allowmodelpredictions', get_string('allowmodelpredictions', 'local_coursepulse'), get_string('allowmodelpredictions_desc', 'local_coursepulse'), 0));
}
