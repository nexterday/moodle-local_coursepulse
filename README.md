# moodle-local_coursepulse

**Advanced Learning Analytics, Student Engagement & Early-Warning Intelligence for Moodle**

**Turn Moodle activity into actionable learning insights.**

CoursePulse is an advanced learning analytics plugin for Moodle, designed to help educational institutions understand student engagement, identify learners who may need support, monitor course participation and make evidence-informed decisions.

Combining event-driven analytics, engagement monitoring, interactive dashboards, configurable alerts and a predictive analytics framework, CoursePulse provides an extensible foundation for modern institutional learning intelligence.

**1\. Why CoursePulse?**

Moodle provides extensive learning management functionality, but understanding what is happening across courses, cohorts and individual learners often requires additional analytical capabilities.

CoursePulse addresses this challenge by transforming Moodle activity into structured, actionable information.

With CoursePulse, institutions can:

- Identify students whose engagement is declining.
- Monitor learning activity over time.
- Discover periods of low participation.
- Compare engagement between cohorts.
- Configure early-warning rules.
- Record and monitor educational interventions.
- Export analytical information for further investigation.
- Connect Moodle to external analytical infrastructure.
- Establish a governed foundation for predictive learning analytics.

The objective is not simply to collect more data. It is to make existing learning activity more useful to educators and institutional decision-makers.

**2\. Feature highlights**

**2.1 Advanced analytics dashboard**

A consolidated dashboard provides an overview of course engagement and student activity.

Key capabilities include:

- Course engagement indicators.
- Student activity statistics.
- Participation trends.
- Recent activity timelines.
- Inactivity monitoring.
- Engagement summaries.
- Alert summaries.
- Cohort comparisons.

The dashboard is intended to provide educators with a practical overview without requiring them to interpret raw event data.

**2.2 Engagement heatmaps**

Visualise when learning activity takes place.

Heatmaps help identify:

- Most active days of the week.
- Peak learning hours.
- Periods of reduced participation.
- Differences in activity patterns.
- Potential scheduling and engagement issues.

These insights can help educators understand how students interact with learning materials throughout a course.

**2.3 Student activity timelines**

CoursePulse provides a structured view of student activity.

Depending on the Moodle events collected, educators can investigate:

- Course access.
- Learning resource views.
- Module activity.
- Assessment-related activity.
- Completion events.
- Engagement patterns over time.

This helps educators understand participation patterns rather than relying exclusively on final grades.

**2.4 Early-warning intelligence**

CoursePulse includes configurable early-warning rules.

Examples include:

- Prolonged student inactivity.
- Low engagement levels.
- Declining participation.
- Insufficient learning activity.
- Other institution-defined engagement conditions.

Alerts can be configured according to institutional requirements.

Importantly, an alert is an indication that a student may benefit from attention. It is not a definitive assessment of academic ability or future performance.

**2.5 Cohort analytics**

Compare engagement patterns across groups and cohorts.

Potential applications include:

- Comparing course sections.
- Monitoring participation across student groups.
- Identifying differences in engagement.
- Understanding changes across reporting periods.

Small-group suppression should be applied where necessary to protect student privacy.

**2.6 Intervention management**

CoursePulse supports recording educational interventions.

Educators and authorised staff can document:

- Support actions.
- Follow-up activities.
- Intervention notes.
- Relevant dates.
- Associated alerts.

This provides a foundation for connecting analytical observations with actual educational support.

**2.7 Predictive analytics framework**

CoursePulse includes a framework for governed predictive analytics.

Its architecture supports:

- Model registration.
- Model documentation.
- Model approval workflows.
- Prediction scoring.
- Prediction storage.
- Performance evidence.
- Calibration documentation.
- Fairness assessment.
- Model drift monitoring.

Predictive analytics must be based on representative institutional data and appropriately validated models.

The included framework does not imply that a scientifically validated student-success prediction model is supplied.

**2.8 Advanced reporting and exports**

CoursePulse supports CSV exports for further analysis.

Institutions can use exported information for:

- Internal reporting.
- Engagement investigations.
- Institutional dashboards.
- Research workflows.
- External business intelligence systems.

Access to reports should be governed by Moodle permissions and institutional privacy policies.

**3\. Enterprise-oriented architecture**

CoursePulse is designed around asynchronous event processing.

The architecture separates Moodle event capture from analytical storage and processing.

**Processing architecture**

                 MOODLE LMS

                     |

                     v

              Event Observers

                     |

                     v

             Durable Event Queue

                     |

          +----------+----------+

          |                     |

          v                     v

     Event Processing     Retry / Backoff

          |

          v

      Feature Store

          |

     +----+----------------+

     |                     |

     v                     v

 Analytics Engine     Alert Engine

     |                     |

     v                     v

 Dashboard             Notifications

     |

     v

 Predictive Analytics

     |

     v

 External Integrations

The architecture is designed to minimise the work performed directly during Moodle event handling.

External analytics destinations are accessed through dedicated adapters.

**Supported analytics destinations**

| **Destination** | **Integration approach** |
| --- | --- |
| PostgreSQL | External analytics database |
| MySQL | External database adapter |
| MariaDB | External database adapter |
| Moodle database | Moodle database API |
| ClickHouse | HTTPS ingestion |
| OpenSearch | HTTPS REST/Bulk API |
| MongoDB | Institution-operated HTTPS gateway |
| Kafka | Kafka REST Proxy integration |

PostgreSQL is the recommended default external analytics destination.

MongoDB and Kafka integrations use gateway or REST interfaces rather than native database or broker wire-protocol drivers.

**4\. Reliability and operational management**

CoursePulse incorporates reliability mechanisms intended for institutional deployments.

These include:

- Asynchronous event processing.
- Event fingerprinting and idempotency mechanisms.
- Queue processing locks.
- Retry and exponential backoff.
- Dead-letter queue handling.
- Failed-event replay.
- Processing diagnostics.
- Back-pressure controls.
- Configurable retention.
- Operational monitoring.

These mechanisms help reduce the risk of lost events and make processing failures easier to investigate.

Actual delivery guarantees depend on the selected destination adapter and its implementation.

**5\. Security and privacy**

Learning analytics involves sensitive educational information.

CoursePulse is designed with privacy and access control considerations.

Security-oriented features include:

- Moodle capability-based permissions.
- HMAC-based pseudonymisation options.
- HTTPS requirements for external integrations.
- TLS certificate validation.
- Configurable data retention.
- Privacy metadata and callbacks.
- Restricted dashboard access.
- Controlled analytics exports.

Institutions remain responsible for establishing:

- A lawful basis for processing.
- Appropriate student notices.
- Data retention policies.
- Access-control policies.
- Data residency requirements.
- External processor agreements.
- Appropriate privacy and security assessments.

Pseudonymised information should not be assumed to be anonymous.

**6\. Administrator guide**

**Step 1 — Installation**

1. Back up the Moodle installation.
2. Extract the local_coursepulse directory.
3. Copy it into Moodle’s /local/ directory.
4. Visit Site administration → Notifications.
5. Complete the plugin installation or upgrade.

**Step 2 — Configure analytics storage**

Navigate to:

**Site administration → Plugins → Local plugins → CoursePulse**

Select the analytics destination.

For PostgreSQL, configure:

- Database hostname.
- Port.
- Database name.
- Username.
- Password.
- TLS configuration.

Use a dedicated account with the minimum required permissions.

**Step 3 — Configure event collection**

Enable the relevant Moodle event collection settings.

Configure the events required by your institution’s analytics objectives.

Avoid collecting information that is unnecessary for the stated educational purpose.

**Step 4 — Configure reliability**

Review:

- Batch size.
- Processing intervals.
- Retry limits.
- Retention periods.
- Queue diagnostics.
- Pseudonymisation settings.

**Step 5 — Configure alerts**

Establish institutional thresholds for inactivity and engagement.

Start with conservative rules and evaluate their usefulness before expanding their application.

**Step 6 — Configure access**

Grant dashboard permissions only to authorised roles.

Review access to:

- Course analytics.
- Student-level information.
- Intervention records.
- Reports and exports.
- Administrative diagnostics.

**Step 7 — Monitor processing**

Run Moodle cron and inspect scheduled task execution.

Check:

- Queue depth.
- Processing failures.
- Dead-letter records.
- Adapter connectivity.
- Data freshness.

**7\. Instructor guide**

CoursePulse is intended to support educators in identifying students who may benefit from additional attention.

A typical workflow:

1. Open the relevant course dashboard.
2. Review engagement statistics.
3. Examine activity heatmaps.
4. Identify students with reduced participation.
5. Inspect relevant activity timelines.
6. Review generated alerts.
7. Record appropriate interventions.
8. Monitor subsequent engagement.

The goal is to support timely educational intervention, not to replace professional educator judgement.

**8\. Predictive analytics governance**

CoursePulse provides a foundation for institutionally governed predictive analytics.

Before activating a predictive model, institutions should establish:

- A clearly defined prediction outcome.
- A representative training dataset.
- Appropriate temporal training and validation splits.
- Discrimination and calibration measurements.
- Subgroup performance analysis.
- Fairness assessment.
- Drift monitoring.
- Independent model review.
- Human oversight.

Models should be reviewed periodically and withdrawn when their performance or suitability cannot be maintained.

No prediction should be used as the sole basis for consequential educational decisions.

**9\. AI integration framework**

CoursePulse provides an architectural foundation for optional AI-assisted analytical summaries.

Potential applications include:

- Summarising course engagement patterns.
- Explaining changes in participation.
- Producing instructor-facing analytical narratives.
- Summarising aggregated cohort information.
- Supporting institutional reporting.

AI functionality must remain subject to institutional approval, privacy requirements, data minimisation and appropriate external-provider agreements.

AI-generated summaries should not be treated as verified assessments of individual students.

**10\. Testing and release status**

**Release:** 0.2.0\
**Plugin:** local_coursepulse\
**Minimum Moodle target:** 4.4\
**Release classification:** Alpha / integration candidate

The 0.2.0 development package includes:

- PHP source validation.
- Standalone automated tests.
- XMLDB schema checks.
- Language-key consistency checks.
- ZIP integrity validation.

The following still require validation in an actual institutional environment:

- Moodle installation and upgrade.
- Moodle PHPUnit and Behat suites.
- Live database integration.
- External adapter contract tests.
- Performance and concurrency testing.
- Privacy export and deletion integration.
- Predictive model validation.

CoursePulse 0.2.0 should therefore be evaluated in a staging environment before production deployment.

**11\. Roadmap**

CoursePulse is designed for continued development.

Potential future enhancements include:

- Real-time dashboards and event streaming.
- Advanced configurable visual analytics.
- More sophisticated engagement models.
- Additional external analytics connectors.
- Enhanced intervention workflows.
- Expanded API functionality.
- Advanced institutional reporting.
- Governed AI-assisted insights.
- More extensive Moodle compatibility testing.

**12\. Project vision**

CoursePulse aims to provide Moodle institutions with a comprehensive learning analytics platform that connects learning activity, engagement intelligence, educational interventions and institutional reporting.

By combining an extensible architecture with responsible analytics governance, CoursePulse provides a foundation for moving from reactive student monitoring towards more informed and proactive educational support.

