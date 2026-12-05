# CoursePulse architecture — 0.2.0

Moodle event observers perform minimal local writes only. They fingerprint events, update hourly feature buckets and learner/course aggregates, then enqueue events. Scheduled tasks deliver batches to the configured adapter, retry transient failures with exponential backoff, and move exhausted events to a dead-letter store. External HTTP adapters use TLS-verified HTTPS; PostgreSQL uses PDO_PGSQL and MySQL/MariaDB use PDO_MYSQL and transactional inserts with unique event keys.

The dashboard reads local aggregates for course-level KPIs, hourly weekday heatmaps, recent activity and transparent engagement indicators. Alert rules generate human-review support signals. Intervention notes are staff-only records. CSV exports are capability-checked and audited.

The model registry stores versioned model cards and evidence. Predictions are separately stored; prediction activation is disabled by default. This package does not include a trained or validated model. Model approval requires documented outcome, horizon, dataset, temporal train/test separation, calibration, subgroup metrics, drift baseline and reviewer evidence.

Versioned external API methods use Moodle external-function validation, context validation and capabilities. Kafka REST Proxy and MongoDB ingestion are gateway-based integrations.

AI summary integration is an optional provider interface. It is blocked unless admin compliance gates are enabled and forwards only whitelisted numeric aggregates; no provider is bundled or invoked by default.
