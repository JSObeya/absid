# System Architecture — `absid-membership-portal`

## 1. Architectural Pattern

`absid-membership-portal` is engineered as a **Modular Monolith** built on **Laravel 13.x** (PHP 8.3+), designed to run cleanly on Hostinger shared/business web hosting without requiring Docker, Redis, WebSockets, a persistent Node.js server, or Supervisor daemon workers.

### Verified Target Environments

| Layer | Local Development (Laragon) | Production (Hostinger — `absid.org`) |
|---|---|---|
| **PHP Runtime** | PHP 8.5.6 CLI (plus 8.3.30 / 8.4.12) | PHP 8.3.38 default (`/opt/alt/php83..85` available) |
| **Composer Platform Target** | Locked via `composer.json` `platform.php: 8.3.38` | Composer 2.9.8 |
| **Database** | MySQL 8.4.3 (`utf8mb4_unicode_ci`) | MariaDB 12.3.4 (`utf8mb4_unicode_ci`) |
| **Frontend Build** | Node v24.15.0, npm 11.12.1, Vite (compiled locally) | Pre-built static assets in `public/build` (no Node on server) |
| **Disabled PHP Functions** | None | `exec`, `shell_exec`, `symlink`, `proc_open`, `popen`, etc. |
| **Shell Symlinks** | Supported | Supported via SSH (`ln -s`) |
| **Sessions / Cache / Queue** | Database driver | Database driver + cron `schedule:run` / `--stop-when-empty` |

> **Hostinger Constraint Mitigation:** Because PHP's `symlink()`, `exec()`, and `proc_open()` are disabled on Hostinger, runtime code never invokes shell processes or PHP `symlink()`. Storage linking during deployment uses SSH `ln -s`, and all PDF/QR generation uses pure PHP libraries (`barryvdh/laravel-dompdf` + `bacon/bacon-qr-code` / `chillerlan/php-qrcode` SVG/GD).

---

## 2. Technology Stack

- **Backend Framework:** Laravel 13.x (`laravel/framework ^13.0`)
- **Frontend Stack:** Blade + Livewire 3/4 + Alpine.js + Tailwind CSS v4 + Vite
- **Icons & Charts:** Lucide Icons (`lucide` / Blade SVG components) + Chart.js
- **RBAC:** `spatie/laravel-permission` (`^6.x`) + Laravel Policies & Gates
- **Two-Factor Authentication:** RFC 6238 TOTP (`pragmarx/google2fa` or pure-PHP TOTP service) + recovery codes
- **PDF & QR Generation:** `barryvdh/laravel-dompdf` (`^3.x`) + `chillerlan/php-qrcode` (or `bacon/bacon-qr-code`)
- **Database Layer:** Eloquent ORM with strict mode, DB transactions, pessimistic row locking (`lockForUpdate`), and indexed schemas
- **Testing:** PHPUnit / Pest feature, unit, and integration tests with fake mailers and sandbox payment mocks

---

## 3. Functional Modules (19 Modules)

```
app/
├── Actions/                 # Focused single-purpose invokable actions
├── Console/Commands/        # Secure one-time super-admin creation, queue cron helper
├── Enums/                   # ApplicationStatus, MembershipStatus, PaymentStatus, PaymentType, etc.
├── Events/ & Listeners/     # Audit logging, workflow notifications
├── Http/
│   ├── Controllers/
│   │   ├── Public/          # Homepage, About, Membership, Directory, Verify, News, Events, Resources, Contact, CMS, Sitemap
│   │   ├── Auth/            # Register, Login, Email Verification, Password Reset, 2FA Challenge
│   │   ├── Member/          # Member Dashboard, Application Wizard, Invoices/Payments, Docs, Profile, Training, Welfare
│   │   ├── Admin/           # Executive Dashboard, Applications, Endorsements, Council, Honorary, Members, Finance,
│   │   │                    # Certificates, Training, Resources, Partners, Welfare, CMS, Users/Roles, Settings, Audit
│   │   ├── Payment/         # Paystack/Flutterwave Callbacks & Signed Webhooks
│   │   └── SecureFileController.php  # Authorized streaming of private storage files
│   ├── Middleware/          # SecurityHeaders, EnsureTwoFactorVerified, EnsureActiveMember, AuditRequestContext
│   └── Requests/            # FormRequest validation classes for all state-changing endpoints
├── Livewire/                # Interactive Application Wizard, Directory Search, Admin Tables & Filters
├── Models/                  # Normalized Eloquent models across all 19 domains
├── Notifications/           # Database + Mail notifications (templates configurable)
├── Policies/                # Server-side authorization policies for every sensitive resource
└── Services/
    ├── Workflow/            # ApplicationStateMachine, EndorsementService, CouncilDecisionService, HonoraryConferralService
    ├── Finance/             # InvoiceService, PaymentService, PaystackGateway, FlutterwaveGateway, ReconciliationService
    ├── Membership/          # RegistrationCompletionService, RegistrationNumberGenerator, DirectoryService
    ├── Document/            # CertificateService, IdCardService, VerificationService, PrivateFileService
    ├── Security/            # AuditLogService, TwoFactorService, HtmlSanitizerService
    └── Analytics/           # DashboardAnalyticsService, ReportExportService
```

---

## 4. Security Architecture

1. **Defense-in-Depth Authorization:** Spatie Permissions + Laravel Policies + Middleware + active `executive_appointments` check for endorsements.
2. **Private Document Isolation:** All applicant uploads, payment evidence, welfare documents, and authorized signatory images are stored on the `private` disk (`storage/app/private`), never under `public/`. Access goes solely through `SecureFileController` with policy verification and audit logging.
3. **Immutable Audit Logging:** Critical actions (endorsements, council decisions, honorary conferrals, fee schedule edits, payment verifications, adjustments, certificate issuances/revocations, role assignments, welfare approvals/disbursements) write append-only records to `audit_logs` via `AuditLogService`. Application policies forbid update/delete on `AuditLog`.
4. **Financial Integrity:** All amounts stored in integer kobo; server-side gateway verification + HMAC-SHA512 webhook verification (`X-Paystack-Signature`) + idempotent `payment_webhook_events` + DB transactions + adjustment entries instead of mutating verified payments.
5. **Security Headers Middleware:** `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Content-Security-Policy`, and `Strict-Transport-Security` (when HTTPS).
6. **Public Verification Hardening:** Cryptographically random 64-char verification tokens (`bin2hex(random_bytes(32))`), strict rate limiting (`throttle:verification`), and zero leakage of PII (no email, phone, address, or documents).

---

## 5. Hostinger Deployment Topology

```text
/home/u986744484/domains/absid.org/
├── app/                     # Private Laravel repository (Git clone of JSObeya/absid)
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── storage/             # Private files, logs, caches (never web-accessible)
│   ├── vendor/
│   └── .env                 # Production secrets (600 permissions, outside web root)
└── public_html/             # Web document root ONLY
    ├── index.php            # Boots ../app/vendor/autoload.php & ../app/bootstrap/app.php
    ├── .htaccess            # Laravel rewrite rules + security blocks
    ├── build/               # Pre-compiled Vite CSS/JS assets
    ├── robots.txt
    └── storage -> ../app/storage/app/public  # Public media symlink (created via SSH ln -s)
```

Optional VPS enhancements (Redis cache/queues, Supervisor workers, Horizon, automated offsite S3 backups, ClamAV malware scanning) are documented separately in `HOSTINGER_DEPLOYMENT.md`.


## 03B local development • 2026-12-21

See CMS_ARCHITECTURE.md for content administration, versioned approvals, member collections, scheduling, reporting and protected media. Quill 2.0.3 is bundled locally by Vite and loaded only when formatting is requested.
