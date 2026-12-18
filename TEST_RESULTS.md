# Automated Test & QA Results — `absid-membership-portal`

**Execution Date:** 2026-12-18  
**Environment:** Windows + Laragon, PHP 8.5.6 (Composer platform-locked to Hostinger PHP 8.3.38), Laravel 13.48.0, MySQL 8.4.3 (`absid_portal_testing`)  
**External Services:** `Mail::fake()`, `Notification::fake()`, `Storage::fake('private')`, Payment Sandbox Mode (zero live financial transactions initiated)

---

## 1. Automated PHPUnit Test Run (`php artisan test`)

**Result:** **17 passed, 0 failed (150 assertions)** — Duration: `86.20s` — Exit Code: `0`

| Suite & Test Case | Status | Duration |
|---|---|---|
| `Tests\Unit\ExampleTest` — that true is true | PASS | 0.01s |
| `Tests\Feature\Auth\AuthenticationTest` — applicant can register and verify email | PASS | 33.55s |
| `Tests\Feature\Auth\AuthenticationTest` — user can login, reset password, and verify TOTP 2FA (+ QR SVG) | PASS | 1.13s |
| `Tests\Feature\ExampleTest` — the application returns a successful response | PASS | 0.15s |
| `Tests\Feature\Finance\PaymentIntegrityTest` — registration fee cannot be created before application approval | PASS | 0.81s |
| `Tests\Feature\Finance\PaymentIntegrityTest` — amount & currency validation, Paystack HMAC-SHA512 webhook signature, duplicate idempotency, immutable verified payments & financial adjustment | PASS | 1.28s |
| `Tests\Feature\Membership\ApplicationWorkflowTest` — official fees match schedule (`PRO` ₦2,000, `ASS` ₦3,000, `HON` ₦5,000 + ₦10,000 reg) and honorary self-apply is blocked | PASS | 1.49s |
| `Tests\Feature\Membership\ApplicationWorkflowTest` — form issuance blocked before fee verification; draft save, malicious `.php` upload rejection, private PDF upload & submission work | PASS | 2.02s |
| `Tests\Feature\Membership\EndorsementAndApprovalTest` — two distinct active-appointment executive endorsements enforced, duplicate blocked, no auto-approval, material change invalidates endorsements, correction & resubmission, council approval | PASS | 3.20s |
| `Tests\Feature\Membership\EndorsementAndApprovalTest` — honorary membership requires General Body conferral before registration fee invoicing | PASS | 2.04s |
| `Tests\Feature\Membership\RegistrationAndDocumentsTest` — sequential unique reg numbers (`ABSID/PRO/YYYY/000001`, `000002`), unapproved template gating, DomPDF A4 Certificate & ID-1 Card PDF + QR generation, public verification (zero PII leakage), revocation & versioned reissuance | PASS | 28.28s |
| `Tests\Feature\Operations\OperationsAndCmsTest` — CMS publishing sanitizes XSS (`<script>` stripped) and renders publicly | PASS | 1.73s |
| `Tests\Feature\Operations\OperationsAndCmsTest` — training capacity, automatic waitlist, attendance, distinct participation certificate & CSV exports | PASS | 1.79s |
| `Tests\Feature\PublicSite\PublicWebsiteSmokeTest` — all 17 public pages & sitemap return HTTP 200 with authoritative ABSID Vision, Mission, 7 Objectives & HTTP security headers | PASS | 2.13s |
| `Tests\Feature\Security\SecurityAndAccessControlTest` — unauthorized `/admin` access & private document IDOR blocked | PASS | 1.77s |
| `Tests\Feature\Security\SecurityAndAccessControlTest` — directory requires explicit consent and admin approval, hides immediately on consent withdrawal | PASS | 2.03s |
| `Tests\Feature\Security\SecurityAndAccessControlTest` — welfare confidentiality, approval vs disbursement separation of duties & immutable `audit_logs` | PASS | 1.62s |

---

## 2. Defect Found & Fixed During Testing

- **Issue:** `chillerlan/php-qrcode` v5.x removed `QRCode::OUTPUT_MARKUP_SVG` / `QRCode::ECC_M` constants in favor of `QRMarkupSVG::class` (`outputInterface`) and `EccLevel::M`.
- **Fix:** Updated both `App\Services\Document\CertificateService::generateQrDataUri()` and `App\Services\Security\TwoFactorService::getQrCodeSvg()`, added SVG QR assertion to `AuthenticationTest`, and re-ran the full test suite (all 17 tests passed).

---

## 3. Build & Dependency Security Checks

- **Frontend Production Build (`npm run build`):** Passed cleanly in `11.56s` (`public/build/manifest.json`, minified CSS `63.53 kB` / `12.78 kB` gzip, JS `607.37 kB` / `172.21 kB` gzip).
- **Composer Security Audit (`composer audit`):** `No security vulnerability advisories found.`
- **Hostinger Compatibility Verification (SSH):** Verified `PHP 8.3.38`, `MariaDB 12.3.4`, `Composer 2.9.8`, `Git 2.43.7`, all required PHP extensions present, and locked `composer.json` `config.platform.php = 8.3.38`.

---

## 4. Browser Verification Status

- **Automated Chrome Browser QA:** Blocked by local environment configuration (`DevToolsActivePort` not found in default Chrome profile — Chrome remote debugging not enabled on host).
- **Action Required for Visual Screenshots:** Enable Chrome remote debugging at `chrome://inspect/#remote-debugging` (or preview locally via Laragon at `http://absid-membership-portal.test` / `php artisan serve`) and re-run visual verification to capture desktop/tablet/mobile screenshots prior to production launch.
