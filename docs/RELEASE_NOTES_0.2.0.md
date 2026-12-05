# CoursePulse 0.2.0 — release notes

## Delivered in this build

- PostgreSQL-first adapter architecture with external MySQL/MariaDB (PDO_MYSQL), Moodle DB, ClickHouse, OpenSearch, MongoDB HTTPS gateway and Kafka REST Proxy.
- HMAC event fingerprints, at-least-once delivery, adapter-side idempotency where supported, scheduled queue locking, exponential retry, dead-letter queue and administrator replay.
- Queue back-pressure, hourly feature buckets, operational diagnostics and configurable retention cleanup.
- Course dashboard with KPIs, weekday/hour heatmap, daily timeline, engagement indicators, Moodle-group cohort comparisons with small-group suppression, early-warning alerts, staff intervention notes and audited CSV export.
- Three configurable alert rules: inactivity, low event volume and low engagement; rule enable/disable and automatic resolution when a condition clears or a rule is disabled.
- Model registry, model-card evidence checks, separate creator/approver gate, approved-model scoring pipeline, prediction history and dashboard display. Predictive scoring is disabled by default.
- Versioned external API summary endpoint and optional AI summary provider interface behind explicit compliance gates.
- Expanded privacy metadata/export/deletion handling for local event, feature, alert, intervention, prediction, model-governance and audit records.
- PHP syntax CI, standalone unit checks, Moodle PHPUnit test sources and XML schema checks.

## Important limitations

- No Moodle core or configured Moodle database was available in the build environment. Moodle installation, upgrade, PHPUnit, Behat, privacy API and role tests have not been executed here.
- No PostgreSQL, MySQL/MariaDB, ClickHouse, OpenSearch, Kafka or MongoDB service was available. Adapter runtime and TLS/authentication integration tests remain deployment acceptance work.
- Predictive models are institution-supplied. The plugin checks that model-card evidence fields are present and that a different administrator approves a model; it cannot independently establish scientific validity, fairness or calibration. No trained model is bundled.
- AI provider implementations are institution-supplied. No AI service is bundled or called by default.
- External destination deletion/retention propagation remains an institution-operated integration responsibility. MongoDB and Kafka are HTTPS-gateway integrations, not native wire-protocol clients.
- Treat this as an alpha/integration candidate, not a production-certified Moodle plugin.
