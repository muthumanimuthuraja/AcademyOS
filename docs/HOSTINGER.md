# Hostinger Business Deployment Checklist

**State:** not audited, not connected, not deployed.

## Preflight (no destructive actions)
- Identify current live domain, website stack and document root.
- Confirm backups of current site and databases.
- Verify PHP version/extensions, Composer/SSH, MySQL quotas, cron and resource ceilings for the **actual** Hostinger plan.
- Determine whether a subdomain can be mapped to Laravel's `public/` directory.
- Confirm SSL, private storage, file permissions and external backup/restore options.

## Proposed isolated topology
- Existing website: unchanged at its current domain
- AcademyOS demo: `app.<existing-domain>` or another new subdomain
- Laravel application: isolated path; only `public/` is web-accessible
- Database: fresh MySQL credentials, no access to existing site's data
- Demo dataset: fictitious students and institutions only

## Deployment safeguards
- Require explicit approval before changes to live DNS, production resources or hosted app publication.
- Never write project secrets into Git.
- Test locally/CI before Hostinger deployment.
- Run migrations against the new AcademyOS database only.
- Verify SSL, login, tenant isolation, imports, PDF authorization and logs.
- Confirm current website still works.
- Record exact deployment revision and rollback steps.

## GitHub automation
Set up **CI first**. Production deployment is intentionally excluded until access, secrets, resource limits, backups, test gates and approval are in place.

## Isolated staging release

Record the effective Git deployment branch, target path and auto-deploy setting from hPanel before selecting a release target. The historical screenshots showed the tenancy foundation branch deploying to the existing site's `public_html`. Verify the current mapping before using it to make any release decision.

- Use a separate staging hostname or an access-restricted AcademyOS staging instance. Confirm its document root resolves to the selected release's `public/` directory. Keep the project root, shared storage, release metadata and secrets outside the public tree.
- Record CLI PHP and extensions with `php -v` and `php -m`, Composer with `composer --version`, and the hosting plan's database privileges, limits and backup schedule. Confirm PHP CLI and the web runtime use compatible versions.
- Start from the reviewed full commit SHA with successful CI. Run `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` and `composer check-platform-reqs --no-dev` in the release directory. Store staging credentials in the private environment, with an independent database and a persistent application key.
- Configure `APP_ENV=production`, `APP_DEBUG=false`, the staging HTTPS `APP_URL` and `SESSION_SECURE_COOKIE=true`. Set a private mail sink and use fabricated records. Confirm the resolved database target, back it up, run `php artisan migrate --force`, then build config and route caches.
- After switching the isolated document root, check HTTPS `/up` and `/login`, authentication, tenant and branch permissions, error logs and the existing site's baseline. A staging health check alone does not verify Laravel can complete a database-backed operation.
- Record the release SHA, prior SHA, database backup identifier, migration status and smoke-test results. Keep the previous release available. If a release fails, switch the isolated document root back only after confirming database compatibility. For incompatible schema changes, use the tested database restore or a reviewed forward fix. Do not run a blind migration rollback against live data. Re-run smoke tests after recovery.
