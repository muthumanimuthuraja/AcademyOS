# AcademyOS Product Roadmap

## Stage 0 — Validation and environment
- [x] GitHub repository identified and accessible
- [x] Foundational roadmap documented
- [ ] Repository made private by owner
- [ ] Confirm existing website domain, stack and Hostinger Business limits
- [ ] Backup and rollback assessment for existing website
- [ ] Validate demo CSV and NEET/JEE calculation specifications

## Stage 1 — Secure Laravel foundation
- [ ] Generate real Laravel application, lock dependencies
- [ ] Implement tenant, branch, membership, permissions, and users
- [ ] Unique composite constraints and branch scope policies
- [ ] Login, email verification, password reset and admin MFA
- [ ] Audit logs, rate limits, secure session management
- [ ] Seed *synthetic* organizations, branches and accounts
- [ ] Unit and feature tests for cross-tenant authorization
- [ ] Deploy private demo only after smoke tests

## Stage 2 — Examination intelligence MVP
- [ ] Academic years, programs, batches, enrollment
- [ ] Exams and immutable versioned scoring templates
- [ ] Answer keys, corrections and published score-run snapshots
- [ ] Strict CSV upload mapping and per-row error reporting
- [ ] NEET-style +4/-1, JEE Main MCQ/numerical; rules are configurable
- [ ] Subject, question, topic and cohort analyses
- [ ] Tenant-safe PDF report jobs and secure downloads

## Stage 3 — Pilot hardening
- [ ] Permission matrix and independent tenant-isolation review
- [ ] Load-test 500 students × 180 questions and queued reports
- [ ] Offsite backups and successful restore drill
- [ ] DPDP applicability and children's data processing legal review
- [ ] Accessible UI and browser tests

## Stage 4 — Commercial SaaS
- [ ] Subscription entitlements with trusted payment webhooks
- [ ] Institution signup, trials and plan quotas
- [ ] Billing/reconciliation, plan renewal and cancellation
- [ ] Customer onboarding, support and monitoring

## Stage 5 — Academic ERP expansion
- [ ] Question bank, CBT, faculty, attendance, timetable, syllabus
- [ ] Student and guardian portals
- [ ] Admissions, fees, finance and inventory
- [ ] HR, payroll and integration APIs where required

## Delivery gates
For each feature, require reviewed code, migrations, automated tests, authorization checks, documentation, and reproducible install steps. Never call a stage done without execution evidence.
