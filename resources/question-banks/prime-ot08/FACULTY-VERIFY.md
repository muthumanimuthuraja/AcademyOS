# PRIME OT-08 — faculty verify (before any exam opens)

**NO ANSWER KEY WAS SUPPLIED** — the ANSWER KEY table is blank in
all five source files and there are no solutions. Every answer is
PROVISIONAL (`"answer": "A"`, `answer_provisional: true`, solution
"FACULTY KEY PENDING — provisional answer, do not open exam until
faculty key verified."). 250/250 answers pending. Do not open any
PRIME OT-08 exam until faculty supply the real key for all grades,
each `answer`/`solution` is replaced, and `answer_provisional` is
removed/set false. Entry is LOCKED by the publisher.

## Structure verified on import

- Gr6, Gr7, Gr8, Gr9, Gr10: 50Q each — Mathematics 20 (Q1–20),
  Physics 10 (Q21–30), Chemistry 10 (Q31–40), Biology 10 (Q41–50).
- All 250 questions have 4 non-empty options; no duplicate stems
  within a grade, no duplicate options within a question.
- KaTeX: 708 math segments, 0 parse errors (2 `\mspace` stripped,
  Gr9 Q11/Q16). No header/answer-key leaks, no figure questions
  (embedded images are logos/watermark only).
- Match questions rebuilt as table boxes: Gr6 Q30/Q33/Q37,
  Gr7 Q32/Q36/Q47, Gr8 Q34/Q37/Q45, Gr9 Q30/Q35/Q37, Gr10 Q30.
  Combination options exactly as printed.
- Assertion/Reason options normalised to the standing fixed order
  (A both true + Reason explains, B both true + Reason does not
  explain, C Assertion true/Reason false, D Assertion false/Reason
  true) wherever printed options carried those meanings.

## Items faculty must confirm/fix

1. **Gr9 Q39, Q40, Q49, Q50 (Assertion/Reason):** printed option D
   is "Both A and R are false" — no equivalent in the standing
   fixed order, so printed options were kept exactly. Confirm the
   intended option set and key.
2. **Gr9 Q29:** no options printed under the question (options were
   given once in "Directions for Assertion Reason Questions" after
   Q28). Standard fixed A/R options added; directions text removed
   from Q28. Confirm.
3. **Gr6 Q20 option D** is printed only as "$n$" (options A–C are
   $n \ge 1/2/3$) — looks truncated in the source. Confirm/fix.
4. **Gr10 paper header** prints "OBJECTIVE TEST -07" and date
   21.10.2026 (others OT-08, 05.11.2026); filename and Muthu's
   instruction say OT-08, stored as PRIME OT-08. Confirm.
5. Spelling/LaTeX audit 2026-12-24: "curviers"→"curvier",
   "1435 /s"→"1435 m/s", "$Multipleof4$"→"Multiple of 4",
   Gr8 trig options sinA/cosA→\sin A/\cos A etc., Gr9 Q36
   H2SO4 subscripted. KaTeX re-validated 708 segments, 0 errors.
6. Full visual proofread of every question/options in faculty view
   before opening (figures: none; tables above especially).
