# AcademyOS initial repository audit

Reviewed main at `e7b5174`, the PR #11 head at `d32360c`, open PRs and their branch history, routes, controllers, models, views, migrations, tests, and deployment documentation.

| Area | Observed state |
| --- | --- |
| Tenancy and staff access | Login, logout, throttling, memberships, and branch access tests exist. Institution provisioning, administrator MFA, and a complete permission matrix remain open. Password recovery is proposed in PR #7. |
| School operations | Organization owners/admins can manage branches and batches, maintain rosters, enroll applicants, and mark daily attendance. A comprehensive student lifecycle, guardian records, and staff workflows remain open. |
| Exams and reports | The exam workflow supports CSV responses, configurable marks, ranks, question-level statistics, subject breakdowns, and printable reports. Saved-roster integration is proposed in PR #9. Question banks, paper generation, broader Excel/CSV workflows, and automated PDF production remain open. Exam runs are scoped to an institution. |
| Public demo | PR #11 exposes seven fictional workspace sections and preserves staff login. Its static prototype has no computed scoring or export, and its original tests do not exercise the public route. The follow-up PR adds both and verifies database-free guest access. |
| Deployment | Main used an external Laravel skeleton in CI. PR #6 supplies a standalone skeleton, locked dependencies and a SQLite/MySQL CI matrix. The release branch incorporates that foundation and adds the Hostinger workflow and rollback procedures. |
| Remaining modules | Faculty, fees and finance, HR/payroll, parent/student portals, and production privacy and operational readiness are outstanding. |

The recorded live checks returned HTTP 200 for the homepage and health route and 404 for `/demo`. These requests establish public availability only. The Hostinger document root, SSH execution, and production backup restoration require a staging drill before deployment is enabled.
