# AcademyOS Multi-School ERP

The reference is the supplied Multi School ERP product advertisement. It describes capabilities and six surfaces. AcademyOS will use its own implementation and visual design.

| Release | End-to-end workflows |
|---|---|
| School operations | School and branch administration, academic years, grades, sections, subjects, student and guardian records, admissions through alumni, batch rosters, staff assignments, timetable, leave and daily attendance |
| Academics | Exams, NEET/JEE scoring, gradebook, ranks, report cards, downloadable reports, certificate templates, homework, learning materials, assignments, quizzes and online classes |
| Finance and administration | Fee schedules, instalments, invoices, collections, receipts, reconciliation, fee reports, HR, payroll, stock, asset assignment, library circulation and hostel occupancy |
| Family and staff access | Student and parent reports, attendance, homework, timetable, fees and messages; staff attendance and gradebook, leave, approvals and notices; push, email, SMS and in-app communication |
| Transport and devices | Vehicle and route administration, assigned trips, driver app, GPS and trip history, authorized family tracking, biometric attendance and a Windows sync agent for supported devices |
| Platform operations | Super-admin school provisioning, subscriptions, billing, reports, language settings, audit history, role permissions, backups, restores and school analytics |

The six interfaces are the school web portal, platform super-admin, parent/student app, staff/admin app, driver app and Windows biometric agent. Deliver school and staff web workflows first so the companion applications can use the same APIs and authorization. Add an AI assistant only after school-level permissions and access logging can be enforced.

## Completion checks

- Run admissions through batch enrollment, attendance, an exam, a family report and an auditable fee receipt in a two-school demo.
- Verify cross-school isolation at the UI, API, export, notification and device layers.
- Test mobile flows, failure and retry behavior, backup restoration and school-specific permissions before using live school records.
- Validate provider integrations in their own test environments. Payment gateways, production messaging, biometric devices and live GPS each require their corresponding accounts, hardware or field tests.
