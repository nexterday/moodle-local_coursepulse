# CoursePulse 0.2.0

Advanced Moodle learning analytics plugin — alpha/integration candidate.

## Highlights
- Moodle event capture with deterministic event keys and asynchronous queue delivery.
- PostgreSQL-first analytics adapter architecture; external MySQL/MariaDB, Moodle DB, ClickHouse, OpenSearch, MongoDB HTTPS gateway and Kafka REST Proxy options.
- Retry/backoff, queue locking, back-pressure, dead-letter storage with replay, diagnostics, hourly feature buckets and retention cleanup.
- Instructor dashboard with course KPIs, weekday/hour engagement heatmap, recent activity timeline, engagement indicators and early-warning alerts.
- Configurable inactivity, low-event-volume and low-engagement rules, staff intervention notes, Moodle-group cohort comparisons and audited CSV export.
- Versioned, capability-checked Moodle external API.
- Predictive-model registry and model-card evidence gate; predictions disabled by default.
- Governed AI-summary provider interface with notice/consent, DPA and region gates; no provider is bundled or called by default.

## Install
1. Back up Moodle and deploy to staging first.
2. Copy this directory to `local/coursepulse`.
3. Visit Site administration → Notifications to install/upgrade.
4. Configure Site administration → Plugins → Local plugins → CoursePulse.
5. Keep collection disabled until the privacy, endpoint and retention configuration is approved.
6. Run Moodle cron and inspect scheduled-task and CoursePulse diagnostics.
7. Grant `local/coursepulse:viewdashboard` only to authorised teaching/support roles.

## Storage
PostgreSQL is the default external analytics destination and requires PHP PDO_PGSQL. External MySQL/MariaDB is available through PDO_MYSQL and requires a trusted CA certificate path with server-certificate verification. PostgreSQL requires `sslmode=verify-full`. The PostgreSQL DSN belongs in the endpoint field, e.g. `pgsql:host=analytics-db.example;port=5432;dbname=coursepulse;sslmode=verify-full` where supported by the deployed PDO/libpq stack. External HTTP integrations require HTTPS and valid certificates. MongoDB and Kafka use institution-operated HTTPS gateways, not native database wire protocols.

## Important limits
This release implements the roadmap feature framework, not institutional validation. Engagement and inactivity scores are heuristics, not predictive probabilities. No validated model or AI provider is bundled. Model definitions use an `intercept` and a `weights` object with the supported features `inactivity_days`, `event_count` and `engagement_score`; the model registry and two-person approval workflow are intended for institution-owned validated models. Live Moodle, database, gateway, privacy and load tests remain deployment acceptance criteria. See `docs/ROADMAP.md`, `docs/SECURITY_PRIVACY.md` and `docs/TESTING.md`.
