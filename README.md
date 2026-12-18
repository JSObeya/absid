# ABSID Association Website & Membership Management System (`absid-membership-portal`)

Official website, online membership application portal, executive governance workflow, payment ledger, certificate/ID generation engine, public verification portal, and association operations platform for the **Association of Benue Solar Installers and Dealers (ABSID)** (`https://absid.org`).

---

## Core Architecture & Stack
- **Framework:** Laravel 13.x (PHP 8.3+ platform-locked for Hostinger `PHP 8.3.38`)
- **Database:** MySQL 8.4+ / MariaDB 10.6+ (`utf8mb4_unicode_ci`, InnoDB)
- **Frontend:** Blade + Livewire + Alpine.js + Tailwind CSS v4 + Vite 7 + Chart.js + Lucide Icons
- **Security & RBAC:** Spatie Laravel Permission (12 proposed roles, 32 granular permissions), Laravel Policies, RFC 6238 TOTP 2FA, private file isolation (`storage/app/private`), HTTP Security Headers, append-only immutable `audit_logs`
- **Documents & Verification:** `barryvdh/laravel-dompdf` (A4 Landscape Certificates, ID-1 Digital ID Cards, Official Receipts, Training Participation Certificates) + `chillerlan/php-qrcode` SVG QR verification codes
- **Payments:** Configurable Paystack (primary), Flutterwave (optional), and Authorized Manual Bank Transfer verification, stored in integer minor units (**kobo**, `NGN`), with signed webhooks and idempotency

---

## Local Development Setup (Windows + Laragon)

```powershell
# 1. Install PHP & frontend dependencies
composer install
npm install

# 2. Configure environment
copy .env.example .env
php artisan key:generate

# 3. Create MySQL databases: absid_portal and absid_portal_testing
mysql -u root -e "CREATE DATABASE IF NOT EXISTS absid_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS absid_portal_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Run migrations and official baseline seeders (no fabricated production data)
php artisan migrate --seed

# 5. Create your first Super Administrator interactively (no hardcoded passwords)
php artisan absid:create-super-admin

# 6. Build frontend assets and run automated tests
npm run build
php artisan test
```

---

## Documentation Index

| Document | Purpose |
|---|---|
| [PROJECT_REQUIREMENTS.md](PROJECT_REQUIREMENTS.md) | Authoritative ABSID Vision, Mission, 7 Objectives, Fee Schedule, Pending Governance Decisions & Traceability Matrix |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Modular monolith design, 19 modules, security controls, and Hostinger topology |
| [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) | Normalized table definitions, constraints, indexes, and retention rules |
| [ERD.md](ERD.md) | Mermaid Entity Relationship Diagram |
| [MEMBERSHIP_WORKFLOW.md](MEMBERSHIP_WORKFLOW.md) | 18-state Application state machine, 2-distinct-executive endorsement & Honorary conferral rules |
| [ROLE_PERMISSION_MATRIX.md](ROLE_PERMISSION_MATRIX.md) | 12 roles &times; 32 permissions matrix and 2FA enforcement policy |
| [SECURITY_GUIDE.md](SECURITY_GUIDE.md) | Security controls, private file isolation, NDPA 2023 readiness & incident response |
| [PAYMENT_INTEGRATION.md](PAYMENT_INTEGRATION.md) | Paystack, Flutterwave, manual transfers, kobo integrity & signed webhooks |
| [HOSTINGER_DEPLOYMENT.md](HOSTINGER_DEPLOYMENT.md) | Step-by-step secure shared-hosting deployment for `absid.org` (`app/` outside `public_html/`) + optional VPS upgrades |
| [BACKUP_AND_RESTORE.md](BACKUP_AND_RESTORE.md) | Database + private storage backup automation and restore runbook |
| [ADMIN_USER_GUIDE.md](ADMIN_USER_GUIDE.md) | Secretariat, Executive Council, Finance, Training, Welfare & CMS handbook |
| [MEMBER_USER_GUIDE.md](MEMBER_USER_GUIDE.md) | Applicant & Registered Member portal walkthrough |
| [TEST_PLAN.md](TEST_PLAN.md) | Automated & browser QA strategy covering all 36 acceptance criteria |
| [TEST_RESULTS.md](TEST_RESULTS.md) | Executed automated test run & browser verification report |
| [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) | 10-phase roadmap & acceptance criteria checklist |
| [KNOWN_ISSUES.md](KNOWN_ISSUES.md) | Pending association decisions, Hostinger constraints & limitations |
| [CHANGELOG.md](CHANGELOG.md) | Release history |
