# CoursePulse 0.2.0 roadmap status

This release implements the product and integration framework for all five roadmap phases. It is an alpha/integration candidate, not a production certification.

| Phase | 0.2.0 implementation | Validation still required |
|---|---|---|
| 1 Foundation | Moodle event observers, privacy metadata, capabilities, admin settings, PostgreSQL default and adapters | Install/upgrade on supported Moodle releases; review event coverage and privacy lawfulness |
| 2 Reliability | Event fingerprints, idempotent sinks, retries, dead-letter queue, operational diagnostics, hourly feature buckets, retention cleanup | Failure injection, load and live database tests (queue locking is implemented) |
| 3 Instructor analytics | Dashboard KPIs, hourly weekday heatmap, recent timeline, engagement indicators, group cohort comparisons with small-cell suppression, configurable inactivity/low-event-volume/low-engagement rules, intervention notes, CSV export | Full UX review, localization, accessibility, cohort-size disclosure and Moodle Behat tests |
| 4 Predictive governance | Model registry, prediction storage, model-card evidence validation, approval gate and default-off activation setting | No trained/validated institutional model is bundled; outcome definition, representative data, held-out validation, calibration, subgroup fairness, drift and human review are institution-specific |
| 5 Integrations | Versioned external API, Kafka REST Proxy adapter, MongoDB HTTPS gateway, ClickHouse, OpenSearch and governed AI-summary controls | External API security review; broker/gateway provisioning; AI provider, consent, DPA, data residency and human review |

## Important semantics

- Engagement and inactivity scores are descriptive heuristics, not probabilities of failure or attainment.
- A model may only be marked approved after its model card passes required evidence checks. Passing schema checks is not independent scientific validation.
- Kafka and MongoDB use institution-operated HTTPS gateways (Kafka REST Proxy / MongoDB ingestion gateway); they are not native wire-protocol clients.
- PostgreSQL is the default external analytics destination. External MySQL/MariaDB use PDO_MYSQL; Moodle DB remains an option and may itself run on MySQL/MariaDB or PostgreSQL.
- Moodle groups are used for descriptive cohort comparisons; groups with fewer than five members are suppressed.
- The queue uses at-least-once delivery with deterministic event keys. External sinks must enforce uniqueness to prevent duplicate ingestion.
- Pseudonymised identifiers remain personal data in many jurisdictions. Local support tables still contain Moodle IDs.
