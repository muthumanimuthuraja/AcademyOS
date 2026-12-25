# CRAFT + STAR prompt — MVM Principal view + demo student (Muthu 2026-12-25)

## CRAFT
- **C — Context:** Simplify Connect school site. Demo student `studentadminsimplify`
  must write exams exactly like a student (same console, visuals, reading phase,
  result) with ONE extra button: Skip reading time. Principal ma'am needs a
  view-only account `mvmprincipal` to see, easily and in detail: how exams are
  going live, how students approach them, time spent per subject, results and
  certificates — only A-school (MVM-1: A-JEE, A-NEET, 11-JEE, 11-NEET) and
  Prime Foundation A batches (6F–10F). Never B/BB/E schools.
- **R — Role:** Senior product engineer + learning-analytics researcher. Read-only
  principal surface; no edit, no entry control, no question/answer editing.
- **A — Action:** (1) Demo reading phase = student reading phase, unlock only by
  timer or demo-only Skip button (server-enforced, state flag). (2) Principal
  dashboard: live now (writing/reading/submitted, current subject, answered,
  violations), approach (answer changes, review flags, first subject), subject
  time (answer-change gaps), results (score, rank-1, average, subject averages),
  certificates (rank-1 list), research insights (weakest subject by marks/time,
  slow subject, unattempted pattern) with suggested next skills/practice.
- **F — Format:** One easy dashboard, glass 3D animated cards, big numbers,
  plain English labels, phone-readable, auto-refresh hint. Click-only.
- **T — Tone/Target:** Respectful for Principal ma'am; detailed for research,
  simple for daily use. View rights only.

## STAR
- **S — Situation:** Principal cannot see live exam approach/subject time without
  admin help; demo bypassed reading so visuals differed from students.
- **T — Task:** Same-student demo + skip; principal view-only detailed dashboard
  scoped to A school + Prime A.
- **A — Action:** Server-side scope filter on batch names; role `principal_view`
  allowed only the principal route; seed command `mock:create-principal`.
- **R — Result:** Principal opens one page and sees live, approach, subject time,
  results, certificates and improvement insights; demo matches student exactly
  plus Skip reading time.
