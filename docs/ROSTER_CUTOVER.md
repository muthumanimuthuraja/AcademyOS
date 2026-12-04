# Staging roster cutover

The supplied CSV has 414 student rows in 19 classes for 2026–2027. It contains 628 rows with empty student fields. The importer skips those rows. Some roll numbers recur across classes. Records are keyed by branch, year, class and roll. Preserve leading zeroes and use unique passwords for accounts sharing a roll number. Do not publish the CSV or the credential export.

1. Deploy the tested roster release to staging. Confirm the exact institution and campus, and back up staging's private SQLite database before importing.
2. Sign in as an institution owner or administrator. Open **Student records → Import EvalBee roster**, select the intended campus and **2026–2027**, and select the supplied CSV.
3. Check the preview for **414 students in 19 classes**. If school or campus assignments require separate campuses, split the file by the institution's confirmed campus mapping and import each split under the proper campus. A single import assigns every included class to the selected campus.
4. Confirm the import. The import updates existing class-and-roll rows while retaining their IDs and associated exam history. It creates unique temporary credentials only for new accounts. Download and distribute credentials through private institutional channels.
5. After confirming the real roster, set **ACADEMY_DEMO_ENABLED=false** in staging's private environment and clear any cached application config. Run **php artisan academyos:archive-demo-workspaces** to see the count. Use **--apply** to suspend only workspaces that match the synthetic provisioning signature. This operation preserves database rows for recovery and does not archive real institutions.
6. Verify the dashboard roster and class counts, student sign-in across classes, authorized export visibility and the staging health endpoint. The public demo should return 404 when disabled. Keep the pre-import backup private.

The release uses a reversible demo archive. The command does not delete records based on student names or change production.
