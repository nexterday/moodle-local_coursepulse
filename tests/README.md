# Test plan

This alpha package includes CI syntax linting but does not yet include a full PHPUnit suite.

Before production:
- Add PHPUnit tests for event payload minimisation, queue insertion, retry/backoff, idempotency, adapter selection, pseudonymisation, alert thresholds, retention and privacy export/deletion.
- Add integration tests for PostgreSQL, Moodle DB, ClickHouse, OpenSearch and the MongoDB gateway contract.
- Add Behat tests for capabilities and dashboard access.
- Exercise concurrent cron workers and partial external-write failures.
- Validate Moodle 4.4 and current supported Moodle branches with their matching PHP versions.
- Run PHP_CodeSniffer with Moodle rules, PHPStan/Psalm as appropriate, dependency/security scanning and database upgrade tests.
