# JEE Mock Test LMS

The module runs in the same Laravel workspace as AcademyOS. It uses the existing student directory, authenticated accounts and verified student links. Students confirm their roll to start an assigned mock. Administrators choose the Class 11 or Class 12 question bank and eligible batches. The cohort includes submissions across those selected batches for the same mock.

## Data model

| Table | Purpose |
| --- | --- |
| users, student_records, student_account_links | Existing authenticated identity, roll and student-to-account association |
| jee_questions | Tenant and grade scoped bank with subject, section type, chapter, portion, difficulty and a JSON question, options, answer and solution |
| jee_mocks | Published immutable 75-question snapshot, grade, eligible roster and deterministic set seed |
| jee_attempts | Unique mock and student, stable set, server timestamps, saved answers, marked questions, activity counters and final score |

## Workflow and design

1. Admin opens **JEE Mock LMS**, imports UTF-8 CSV, Excel XLSX, or JSON, checks bank coverage and publishes to the intended class batches. Direct XLSX import requires PHP ZIP and uses the first worksheet with template headers. The downloadable CSV is the field contract. JSON accepts an array with the same field names.
2. A verified student opens **JEE mock tests** and confirms the assigned roll. Set assignment is deterministic. All four sets share the same balanced items to keep comparisons fair. Each set changes question ordering within subject and type, and shuffles MCQ options.
3. The three subject tabs and numbered palette remain usable during the 15-minute reading period. The server accepts responses only during the 180-minute active period. The last saved responses are scored when the server deadline ends.
4. The scorecard opens into question dialogs, subject outcome bars, chapter mastery and revision links. Accuracy excludes omissions in the scorecard, while mastery counts omissions in the total. Mock percentile is the share of submitted scores at or below the candidate score. Ties share a competition rank. Score and answers are available immediately after submission.

The visual system uses the existing AcademyOS system UI typography and light/dark switch. The mock uses #5946D8 for accents, with outcome surfaces #D0FAEC for correct, #FFE1E8 for wrong and #FFEFCE for omitted. Actions have keyboard labels and touch-sized targets. Native HTML and CSS charts include numeric labels. KaTeX loads from a versioned, integrity-checked CDN, and formulas stay readable as source text if rendering is unavailable.

## Deployment sequence

1. Run the SQLite and MySQL pipelines, then install the migration on staging using the existing guarded maintenance procedure.
2. Verify one Class 11 and one Class 12 practice run using fictional accounts. Check time boundaries, save/reconnect, four set variants and rank ties. PHP in production remains on the existing Hostinger plan.
3. Use the existing production backup and migration procedure before activation. Configure Hostinger's scheduler to run Laravel schedule:run every minute, or schedule the jee:finalize Artisan command. This finalizes expired attempts when a student's browser is closed. The browser submits at the deadline while connected and the server finalizes expired attempts on reopen even without the scheduler.
4. Use immediate solution review for practice mocks. Because questions are shared across sets and results are instant, these mocks are not proctored high-stakes exams.

## References

- [NTA JEE Main 2026 Information Bulletin](https://jeemain.nta.nic.in/document/ib-2026/)
- [Moodle Quiz timing and review settings](https://docs.moodle.org/501/en/Quiz_configuration)
- [KaTeX rendering security guidance](https://katex.org/docs/security)
- [Chart.js guidance on accessible chart alternatives](https://www.chartjs.org/docs/latest/general/accessibility.html)

