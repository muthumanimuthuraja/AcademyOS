# AcademyOS — NEET/JEE Academy ERP and Exam Intelligence

> **Status: Laravel foundation under development. Production readiness requires the verification in the Hostinger checklist.**

AcademyOS is an India-focused, multi-tenant academic operations platform for independent schools, NEET/JEE coaching centres, and multi-branch academy chains.

## Objectives
- Tenant and branch isolated institution accounts
- Student, academic-year and batch records
- Configurable NEET/JEE exam templates and versioned scoring
- Secure Excel/CSV response imports and validation
- Question-wise analysis, ranks, and academic performance dashboards
- Approved PDF reports and parent/student portals
- Subscription-ready architecture and optional broader ERP modules

## Architecture direction
- Laravel (supported stable release), PHP, MySQL, Blade/Livewire
- Shared-database tenancy with rigorous tenant-scoped authorization
- One modular monolith; queues and cron only when hosting constraints are verified
- Separate `app.<existing-domain>` subdomain and independent MySQL database
- No operations on the existing live website

## Current delivery
The foundation includes login, tenant and branch access controls, database migrations, and PHPUnit feature tests. Install the application directly with the committed Composer lockfile. See [Local setup](docs/LOCAL_SETUP.md) for installation and verification commands.

See [Implementation roadmap](docs/ROADMAP.md), [Security and operations](docs/SECURITY.md), and [Hostinger deployment checklist](docs/HOSTINGER.md).

## Security and intellectual property
**Important:** This repository was public when initialized. Make it private before uploading proprietary code, institution information, or any sensitive files. Do not commit `.env`, API tokens, SSH keys, payment secrets, student data, test data derived from real students, or private institutional content.

Use fabricated demonstration data only. Production deployment requires security, privacy, backup, restore and load testing.

## Operating principle
Push feature work to branches, run automated tests, request review, and merge only verified releases. Never deploy to production automatically before the hosting setup, secrets management and rollback procedure have been validated.

## Cost
Initial development targets ₹0 additional cash cost by using existing Hostinger Business Web Hosting and free/open-source tooling. Hosting constraints and future operating costs must be verified, not assumed.
