# CoursePulse 0.2.0 validation plan

## Automated checks in this package
- PHP syntax matrix on PHP 8.1, 8.2 and 8.3.
- XML well-formedness check.
- Moodle PHPUnit tests for event-key determinism, bounded analytics scores and model-card evidence validation.

## Required environment-dependent checks
1. Install and upgrade on clean Moodle 4.4 and each explicitly supported release; inspect XMLDB savepoints and plugin check output.
2. Run Moodle PHPUnit and Behat suites with real Moodle core. Test capabilities for teacher, editing teacher, manager and learner roles.
3. Run PostgreSQL integration with PDO_PGSQL; test transaction rollback, duplicate event keys, TLS, credential errors and connection loss.
4. Test MySQL and MariaDB as Moodle DB engines; test local Moodle adapter and XMLDB portability.
5. Provision ClickHouse, OpenSearch, Kafka REST Proxy and MongoDB gateway; verify authentication, bulk partial failures, timeouts, retry idempotency and TLS.
6. Failure-inject queue outages, max-attempt transitions, dead-letter replay procedures, concurrent cron workers and high queue depth/back-pressure.
7. Verify retention, privacy export/deletion across every user-linked table and external destination deletion propagation.
8. Validate dashboard accessibility, localization, cohort small-cell suppression and export authorization.
9. For predictive models, use institution-approved datasets and temporal holdouts; evaluate discrimination, calibration, subgroup errors, drift, leakage and model cards with independent review.
10. Review AI processing and external API threat models before enabling those integrations.

## Current execution boundary
The build environment used to package this ZIP does not include Moodle core, a configured Moodle database, PostgreSQL/MySQL/MariaDB servers, or institutional analytics datasets. Consequently no live Moodle install, PHPUnit/Behat suite, database integration, Windows-style deployment or predictive-model validation is claimed here.
