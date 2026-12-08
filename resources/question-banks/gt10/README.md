# GT-10 exact papers

Converted from the faculty DOCX packages (question paper, answer key,
solutions, teacher copy) for JEE and NEET GT 10.

- `jee-gt10.json`: 75 questions (20 MCQ + 5 numerical per subject).
- `neet-gt10.json`: 180 MCQ (45 Physics, 45 Chemistry, 90 Biology).
- `media/{jee,neet}/`: only the images referenced by the JSON, with
  deterministic names, served via `/mock-assets/gt10/{track}/{file}`.
- JSON text uses LaTeX `$...$` / `$$...$$`, pandoc grid tables and
  `[[IMAGE:pandoc/...]]` placeholders; `MockRichContent` normalizes these
  to KaTeX delimiters, HTML tables and mock-asset image URLs at import.

Known source issues and corrections:

- JEE answer-key DOCX was blank; answers came from the solutions copy.
  Numerical anomalies were corrected: Q21=4, Q24=2, Q46=3, Q49=4.
- JEE Q65 option B was blank in the source; it is `1`
  (options 0, 1, i, -i), matching the original JEE Main 2025 question.
- NEET Q115 options C and D were identical in the source; option D is
  corrected to "Intrafascicular cambium.", matching the standard
  NCERT-derived question.

Replace a tenant's old questions/mocks/attempts and publish GT-10 with:

```bash
php artisan mock:replace-gt10 <tenant-slug> --dry-run
php artisan mock:replace-gt10 <tenant-slug>
```

The command counts first, requires confirmation that an external DB backup
was taken, writes a JSON backup snapshot under
`storage/app/private/mock-backups/`, then deletes/inserts/publishes in one
transaction.
