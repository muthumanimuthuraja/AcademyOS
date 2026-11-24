# Hostinger compatibility findings — 2026-11-23

Evidence: user-provided Hostinger hPanel screenshots. This document records nonsecret technical capabilities only.

## Confirmed
- Hostinger Business Web Hosting, existing domain `chakraaa.online`.
- PHP 8.3 selected in hPanel.
- SSH status active.
- Enabled extensions visibly include `bcmath`, `dom`, `fileinfo`, `mbstring`, `pdo`, `pdo_mysql`, `pdo_sqlite`, `xml`, `zip`, `openssl`, `intl`.
- Database management and backups visible in hPanel.
- GitHub integration points to `AcademyOS`, **feature/laravel-tenancy-foundation**, deployment root `public_html`, auto-deployment shown enabled.
- A Hostinger deployment reported completed; **this is not a successful Laravel runtime test**.

## Critical precautions
1. Existing Hostinger Git deployment targets a development branch. **Do not push further changes to that branch** until auto-deploy is disabled or safely isolated.
2. Hostinger deployment root `public_html` is not a verified safe Laravel webroot. Laravel's `public/` directory must be the only web-accessible entry point.
3. Do not deploy source or secrets to the existing website root.
4. PHP 8.3 is suitable for the selected Laravel 12 target, but **CLI PHP, Composer availability, SSH command execution, MySQL privileges and subdomain mapping remain unverified**.
5. Never store SSH credentials, tokens, passwords or private database connection strings in GitHub.
6. No remote SSH login, hosting modification or new database creation has been performed through this chat.
7. New code work continues on `feature/laravel-security-hardening`, which is distinct from the branch displayed in Hostinger's auto-deploy configuration.

## Safe next verification sequence
- Confirm Hostinger auto-deploy is disabled for the development branch or that its target is isolated from all live website files.
- In an authorized SSH session, run read-only commands: `php -v`, `composer --version`, `php -m`, `pwd`, `ls -la`.
- Confirm a new subdomain can point to `<private-laravel-directory>/public`.
- Create a fresh database only after reviewing naming, privileges, backups and domain isolation.
- Build Laravel with Composer, configure secrets directly in the server environment, run `php artisan migrate --force` only on the isolated new database.
- Smoke-test app, session security, tenant isolation, errors, TLS, logs and rollback before approving production deployment.

## Cost and autonomy
No extra purchases are authorized. GitHub Actions CI runs automatically. Autonomous server access requires a separately authenticated Hostinger connector or an approved agent environment; screenshots do not grant shell access.
