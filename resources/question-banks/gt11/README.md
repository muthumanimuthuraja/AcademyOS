# GT-11 exact papers

Converted 2026-12-13 from Muthu's DOCX packages:
- JEE: "GT-11 7TH APR 2025 SHIFT-1" — 75 questions (Physics/Chemistry/
  Mathematics: 20 MCQ + 5 numerical each).
- NEET: "GT-11 MT-8 PCB" — 180 MCQ (Physics 45, Chemistry 45, Biology 90).

LaTeX formulas, tables and referenced images are preserved. Assertion/Reason
questions use the fixed options with answers remapped by meaning
(NEET Q68 B->A, Q71 C->B); match-the-following questions display as
List-I/List-II (or Column-I/Column-II) table boxes with options exactly as
given. Word papers generated from the same normalized rows live in
workspace/goals/jee-neet-pdf-import-and-locked-cbt/files/GT11/.

Publish: `php artisan mock:publish-gt11 simplify [--dry-run]` — A-JEE/A-NEET
restricted classes only, entry CLOSED by default, result Immediate.
Open entry later with `mock:close-all-exams simplify --reopen` or exam controls.

Faculty-verify corrections made during conversion:
- JEE answer-key DOCX was blank (numbers only); answers came from solutions.
  NEET answers match the supplied answer key (180/180).
- JEE Q22: solution header "(d)" is wrong for a numerical question; worked
  solution gives omega = 10^5, so x = 5.
- JEE Q25: no solution/answer in source (teacher copy repeats the question);
  answer 314 computed from the V-P circle figure
  (W = pi x 10^5 Pa x 10^-4 m^3 = 31.4 J = 314 x 10^-1 J), solution written.
- JEE Q13/Q41, NEET Q46/Q57/Q101/Q128/Q132: match tables rebuilt cleanly
  from mangled source grids (content unchanged).
- NEET Q4: match options broken in conversion; full mappings restored from
  source fragments, answer A unchanged.
- NEET Q42: answer (d) buried inside the solution matrix; matches key D.
- NEET Q50: broken bracket LaTeX repaired.
- NEET Q58: fourth option mislabelled (b) in source, relabelled (d);
  options kept exactly as given.
- NEET Q69: match table was an image; transcribed exactly into a
  List-I/List-II table.
- NEET Q90: stray "Botany" section heading removed from option D.
- NEET Q97/Q108/Q147/Q171/Q178: options were grid tables; converted to
  option text (Q108 figure kept).
- NEET Q6/Q13/Q20/Q30/Q39/Q43/Q61/Q81/Q97/Q114/Q151/Q166: source solution
  is only the answer letter, no worked solution in any supplied file.

Validator (MockQuestionValidator on the publish path): 0 errors, both tracks.
