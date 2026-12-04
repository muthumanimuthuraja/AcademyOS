# AcademyOS assessment workspace

## CRAFT implementation prompt

**Context.** Extend the Laravel application for Indian schools and NEET/JEE academies. Use the supplied spreadsheets, OMR scans, evaluation PDFs and screenshots as workflow references. Keep student material private and use fictional fixtures in demos and tests. Use the official bulletin for each exam year and label internal mock rules separately.

**Role.** Own tenant authorization, assessment data quality, accessibility, PDF layout and recoverable deployment.

**Action.** Build a mock-first student journey with separate JEE and NEET cohorts. Show class selection before mock sign-in, accept roll and password, and enforce timing server-side. Produce results immediately with worked answers, topic-level study priorities, ranks and safe exports. Build staff-led OMR and written moderation, reviewed question intake, paper sets and private profiles. Use unique passwords and verified reset links. Treat uploads as data. Record the provenance of approved original or licensed questions.

**Format.** Deliver original responsive student, faculty, administrator and school workspaces, scorecard and solutions PDFs, and consistently numbered A–D papers and keys. Define the populations used for rank and percentage.

**Target.** Students find and finish the correct mock. Faculty verify the reasoning behind scores and plan revision. Administrators own publication and corrections. School leaders can see only their assigned institution's data.

## STAR acceptance record

| Situation | Task | Action | Result or acceptance gate |
| --- | --- | --- | --- |
| Class and programme overlap | Route students reliably | Interpret numbered rolls and verify roster assignment | Cross-programme entries fail and selected class carries into the two-field form |
| Students need actionable feedback | Report results after submission | Preserve question navigation, worked solutions, subject bars and chapter heatmaps. Refresh standings and offer two PDFs | The scorecard contains outcomes and marks. The solutions variant includes answers and workings |
| Question papers need versions | Build reproducible sets | Group multi-set papers by subject and use deterministic question order | A–D papers and matching per-set scoring keys |
| Roles need distinct access | Keep permissions explicit | Use existing tenant membership, branch membership and account links | Limit profiles, assignments, review, publication and reporting to the appropriate role and institution |
| Scans may be ambiguous | Preserve score provenance | Require template alignment, approved keys, rubric versions and reviewer acknowledgement | A rejected scan or unreviewed grade is never published |

## Reference findings

- The question-summary workbook has 180 question rows and separate correct, incorrect, unattempted, partial and option-frequency fields. The report with the XLS filename is an OOXML workbook with total and subject marks, ranks, and repeated option, key and marks columns. The question-summary import renders aggregate counts or percentages and option distributions.
- Both OMR samples are single-page PDFs. Use the vector Answersheet export as the registered template and writedomr.pdf as the filled raster scan. The offline reader matched 72 registration marks and classified 180 responses, with 130 single marks and 50 blanks. Verify the selected marks against the scan and approve the answer key before scoring.
- The descriptive review PDFs demonstrate per-question marks, worked reasoning and separate faculty moderation. The current written moderation accepts a reviewer-entered rubric and evidence. Automatic handwritten PDF grading remains open.
- ExamGOAL and Aakash illustrate chapter reporting and question drill-down. EvalBee documents scanner review, reports and file exchange.

Sources [NTA JEE Main](https://jeemain.nta.nic.in/documents/) · [NTA NEET bulletin](https://nta.gov.in/cms/uploads/neet_Information_Bulletin_2026_6aee60b758.pdf) · [ExamGOAL Console](https://www.examgoal.com/console) · [Aakash test series](https://dlp.aakash.ac.in/all-india-aakash-test-series-dlp) · [EvalBee](https://evalbee.com/)

## Deployment and remaining work

- Configure a real mail transport and set ACADEMY_RECOVERY_CONTACT to the requested support address on the server. Recovery tokens go to eligible verified account addresses. Students with roster-only identities need an identity-checked institution reset.
- Stage the new student-profile migration with a database backup. Profile data is private to the account and includes an optional preferred name, birth date, phone and bounded photo.
- Next paper intake work needs DOCX, PDF and image extraction with page provenance, a structured review editor and syllabus tagging. Web discovery can suggest public or licensed sources for review.
- Next assessment work needs verified scanner layouts, detailed student-workbook and option-frequency mapping, cross-exam cohort reports, a descriptive PDF review queue and rubric checking. Grading suggestions should carry question-level evidence, partial credit and uncertainty. Check accuracy against anonymized faculty-scored samples before publication.
- Role work remains for faculty subject assignments, reviewer workload, private uploads, school reporting access and tenant-scoped publication history.
