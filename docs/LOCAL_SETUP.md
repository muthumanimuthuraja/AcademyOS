# Stage 1 local setup and Hostinger connection

## Current implementation boundary
This branch contains AcademyOS application-specific Laravel source, migrations, authentication, role/branch guards and feature tests. It does **not** include vendored Laravel dependencies or a Composer lockfile. The GitHub workflow assembles these files on a fresh official Laravel 12 skeleton and runs migrations and tests. Do not deploy until CI passes and a local installation is verified.

## Development setup (PHP 8.2+, Composer, SQLite extension)
```bash
composer create-project laravel/laravel academyos-local "^12.0"
git clone --branch feature/laravel-tenancy-foundation https://github.com/muthumanimuthuraja/AcademyOS.git academyos-source
# Copy application-specific files from academyos-source into academyos-local,
# overwriting matching paths, but keep academyos-local/composer.json and vendor/.
# On Linux/macOS:
rsync -a --exclude='.git' --exclude='.github' --exclude='README.md' --exclude='docs' --exclude='vendor' --exclude='composer.json' academyos-source/ academyos-local/
cd academyos-local
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan test
php artisan serve
```

Use fake institutions and students only. There is deliberately no public registration or default administrator password; provision initial users through an approved secure admin command in a later milestone. Do not manually enable `is_platform_admin` on arbitrary accounts.

## Hostinger hPanel — read-only preflight
1. Sign in yourself at https://hpanel.hostinger.com/ (never share your password or OTP).
2. Open **Websites** and select the existing domain. Note whether it is WordPress, Website Builder, or custom code.
3. Open **Hosting plan / Resources** and record PHP version, MySQL quotas, SSH, cron and available capacity.
4. Open **Domains / Subdomains** to check if a new `app` subdomain can be created without changing the existing website.
5. Check **Files / Backups** and verify recovery options before any production changes.
6. Do not create database, change DNS or upload code until the above has been reviewed and approved.

## Production safety gates
- Make GitHub repository private before proprietary code or data.
- Require SSL, private Laravel files, production `APP_DEBUG=false`, independent database, MFA for administrators, password recovery, verified backup restoration, and tenant isolation tests.
- Laravel must be served through its `public/` directory; never expose project root.
- No production student data until privacy and institutional authorization requirements are addressed.
- GitHub Actions is CI-only; it does not deploy to Hostinger.
