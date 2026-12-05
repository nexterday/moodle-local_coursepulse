# Security and privacy notes

- External endpoints are HTTPS-only, peer/host certificate validation is enabled, redirects are disabled, and only HTTPS protocols are allowed.
- Use dedicated least-privilege credentials and protect Moodle configuration, backups and secret rotation.
- Event payloads intentionally omit IP addresses, raw URLs, free text, assessment answers and secrets.
- HMAC pseudonyms are linkable and should be treated as personal data. Local aggregates, alerts, notes and predictions contain direct Moodle user IDs.
- Apply purpose limitation, lawful basis, notices/consent where required, retention schedules, processor contracts, hosting-region review and data-subject procedures before activation.
- The current privacy provider covers core local event, activity and alert records. Institutions must review newly introduced dead-letter, feature-bucket, note, model and prediction tables and implement/verify all export/deletion propagation for their deployed version before production.
- Alerts and scores are decision-support only. No automated sanction, grading, progression or exclusion decisions are supported.
- Review role/capability assignment, audit-log retention, CSV export handling and model-card approval workflow.
- No AI provider is called by default. Do not enable external summaries until provider security, consent/notice, DPA, data residency and prompt/data minimisation are approved.
