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
