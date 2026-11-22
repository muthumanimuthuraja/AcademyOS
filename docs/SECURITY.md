# Security and Operations Baseline

1. **Tenant isolation:** every organization-owned record must be scoped using the authenticated tenant context; authorization rules must also verify branch membership. Tests must prove URL/ID tampering cannot access another institution.
2. **Minors:** do not import or expose identifiable student data before institutional authorization, privacy assessment, access controls, retention rules and other applicable obligations are addressed.
3. **Authentication:** secure password hashing, rate limits, CSRF, email verification, privilege MFA, revocable sessions and user audit.
4. **Data handling:** private files outside the web root; validate upload type/size/content; checksums and audit metadata; encrypt sensitive data where appropriate.
5. **Secrets:** never commit `.env`, payment keys, database passwords, SSH credentials or student information. Use GitHub environment/repository secrets only once a deployment workflow is properly audited.
6. **Availability:** document backup ownership, independent backup storage, restore exercises, failure alerting, migration rollback and resource monitoring.
7. **Billing:** idempotent verified webhooks and server-side reconciliation. No subscription activation from unverified screenshots.
8. **Deployment:** keep Hostinger's existing website and database untouched; use an isolated subdomain, independent database and release directory.
9. **CI:** run dependency checks, syntax/unit/feature tests and migration tests after the Laravel project exists. No deployment from untested branches.
10. **Security disclaimer:** documented controls are requirements, not evidence that they are already implemented.
