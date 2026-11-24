# Hostinger Business Deployment Checklist

**State:** This checklist records the original hosting preflight. See the release pipeline below for the current deployment design.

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
Production activation requires verified hosting access, backups, and the environment configuration below.

## Isolated staging release

Record the effective Git deployment branch, target path and auto-deploy setting from hPanel before selecting a release target. The historical screenshots showed the tenancy foundation branch deploying to the existing site's `public_html`. Verify the current mapping before using it to make any release decision.

- Use a separate staging hostname or an access-restricted AcademyOS staging instance. Confirm its document root resolves to the selected release's `public/` directory. Keep the project root, shared storage, release metadata and secrets outside the public tree.
- Record CLI PHP and extensions with `php -v` and `php -m`, Composer with `composer --version`, and the hosting plan's database privileges, limits and backup schedule. Confirm PHP CLI and the web runtime use compatible versions.
- Start from the reviewed full commit SHA with successful CI. Run `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` and `composer check-platform-reqs --no-dev` in the release directory. Store staging credentials in the private environment, with an independent database and a persistent application key.
- Configure `APP_ENV=production`, `APP_DEBUG=false`, the staging HTTPS `APP_URL` and `SESSION_SECURE_COOKIE=true`. Set a private mail sink and use fabricated records. Confirm the resolved database target, back it up, run `php artisan migrate --force`, then build config and route caches.
- After switching the isolated document root, check HTTPS `/up` and `/login`, authentication, tenant and branch permissions, error logs and the existing site's baseline. A staging health check alone does not verify Laravel can complete a database-backed operation.
- Record the release SHA, prior SHA, database backup identifier, migration status and smoke-test results. Keep the previous release available. If a release fails, switch the isolated document root back only after confirming database compatibility. For incompatible schema changes, use the tested database restore or a reviewed forward fix. Do not run a blind migration rollback against live data. Re-run smoke tests after recovery.

## AcademyOS release pipeline for chakraa.online

The release workflow tests the exact main-branch revision on SQLite and MySQL and builds a private artifact with Composer's locked production dependencies. Deployment is disabled until the repository variable `HOSTINGER_DEPLOY_ENABLED` is set to `true`. Protect `main` and configure the GitHub `production` environment with the desired review gate and a main-only deployment rule.

### One-time hosting setup

1. Verify the live site, its current document root, and the private Laravel directory in hPanel and SSH. Disable the legacy Hostinger Git auto-deploy for AcademyOS if it can overwrite this site's files.
2. Validate the layout on an isolated staging site before adopting it for production. The activation script assumes `$HOME/academyos/current/public` is web-served and that Apache follows an atomic change of the `current` symlink. If Hostinger fixes the document root to `public_html`, provision a reviewed public-only bridge serving that directory or keep deployment disabled. Verify release markers, dynamic routes, and assets from the actual topology.
3. Provision private `$HOME/academyos/releases`, `bin` and `shared` directories. Bootstrap `current` as a relative symlink such as `releases/baseline` to a backed-up, working Laravel release. Put the existing AcademyOS environment file and writable storage under `shared/.env` and `shared/storage`. Preserve the existing app key. For SQLite use an absolute path to a persistent private database file. Confirm production mode, debug off, and an isolated database. Keep other sites outside these paths.
4. Install the reviewed `deploy/activate-release.sh` as `$HOME/academyos/bin/activate-release`. Verify Bash, GNU `mv`, tar, curl, flock, and PHP 8.3 with the production database driver under noninteractive SSH. Configure `ACADEMYOS_PHP` in the server-side launcher if plain `php` points to a different version.
5. Set production environment secrets `HOSTINGER_SSH_PRIVATE_KEY` and `HOSTINGER_SSH_KNOWN_HOSTS`. Verify the server host key through a trusted Hostinger channel. Set environment variables `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_USER` and, where needed, `HOSTINGER_SSH_PORT`. Use a dedicated deployment key and keep credentials out of the project and logs.
6. Take a backup of the application's private settings, persistent files, database, and existing web entry point. Verify a restoration in an isolated environment. Enable deployment only when the baseline works from the final topology.

### Deploy and recover

- Main updates build and retain an artifact for 14 days. When enabled, the deploy job uses the production environment and verifies the commit is still the tip of `main` before handing it to the server. Manual dispatch also runs the test matrix and is restricted to `main`.
- The server extracts behind the web root, checks the schema and production settings, and atomically switches `current`. It verifies the exact release marker, health route and staff sign-in over HTTPS. A smoke failure restores the previous symlink. Check the real public demo after it lands and verify staff sign-in with an approved test account.
- Releases with pending migrations stop before switching. For a schema change, schedule a write freeze and tested database backup, unpack the tested artifact into a private staging directory with shared settings, and apply and verify the migration as an explicit maintenance step. Check that the previous code can still run on the new schema before proceeding with deployment. Use an approved maintenance plan for incompatible changes.
- For code rollback, acquire the same `deploy.lock`, create a temporary symlink to the last known good release, atomically replace `current` with `mv -Tf`, and verify HTTPS health and sign-in. For failed schema changes, restore the matching backup during the maintenance window before reopening writes. Retain the previous release and keep backups outside the release tree.
