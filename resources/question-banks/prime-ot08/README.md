# PRIME OT-08 question bank (SPF Gr6–10)

Source: `PRIME_OT-08_Gr.{6,7,8,9,10}_MVM.docx` (Muthu confirmed
2026-12-21 these papers are for SPF 6F–10F students, replacing the
earlier OT-04 Physics-only upload). Each paper: 50 MCQ, 50 marks,
+1 correct / 0 wrong (no negative), 5 min reading + 75 min writing.
Maths Q1–20, Physics Q21–30, Chemistry Q31–40, Biology Q41–50.

Files: `gr6.json` … `gr10.json`, each 50 rows, schema
`subject, grade, chapter ("PRIME OT-08"), portion, difficulty,
kind ("mcq"), question, option_a..d, answer, solution,
source_number, answer_provisional`. Extracted with pandoc (OMML
maths -> `$...$`); KaTeX sweep 708 segments, 0 errors. Match
questions are markdown table boxes; Assertion/Reason and Statement
lines each start on a new line; A/R options in standing fixed order
where the printed options match those meanings.

**No answer key was supplied** (key table blank in every file):
every `answer` is provisional `"A"` with `answer_provisional: true`
and a FACULTY KEY PENDING solution. Publish with
`mock:publish-prime-ot08 {tenant} [--dry-run]` — entry LOCKED,
results post-later, candidates = grade F batch + faculty demo.
Do not open until faculty key replaces provisional answers and
proofread is done. See FACULTY-VERIFY.md.
