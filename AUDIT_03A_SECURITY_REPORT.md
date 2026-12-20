# ABSID Audit 03A — Security Hardening Report

**Release:** `v1.2.0` (Audit 03A — Priority Security Hardening & Functional Integrity Completion)  
**Baseline Release:** `v1.1.1` (Git commit `252f866`)  
**Verification Date:** 2026-12-20  

---

## 1. Executive Security Summary

Audit 03A independently verified and remediated all confirmed security findings across two-factor authentication, session lifecycle management, payment gateway enforcement, private technical resource distribution, governance role revocation, public tracking abuse resistance, and audit-log confidentiality.

All security controls were verified with targeted automated regression tests (`tests/Feature/Audit/SecurityHardening03ATest.php`) and `composer audit --no-interaction` (0 known vulnerability advisories).

---

## 2. Remediated Security Findings

### SEC-03A-01 (Critical): Unverified 2FA Session Authenticator Replacement & Data Export Bypass
- **Original Problem:** Account security routes (`/account/security`, `/account/security/2fa/begin`, `/account/security/2fa/confirm`, `/account/security/2fa/disable`, `/account/security/password`, `/account/security/data-export`) were mounted solely behind `auth` middleware without the `2fa` challenge gate. An attacker holding a stolen password for a 2FA-enabled user could log in, bypass `/two-factor/challenge`, navigate to `/account/security/2fa/begin` + `/confirm`, and silently replace the victim's enrolled TOTP secret or export personal NDPA data.
- **Source-Code Remediation:**
  - `routes/web.php`: Mounted all `/account/security*` routes inside `['auth', 'active.user', '2fa']` with targeted rate limiting (`throttle:6,1` on 2FA/password actions, `throttle:5,1` on NDPA data exports).
  - `app/Http/Controllers/Auth/TwoFactorController.php`:
    - Added defense-in-depth `requiresTwoFactorChallenge()` checks across all endpoints (logging `security.2fa_unverified_enrollment_blocked` and `security.2fa_unverified_confirm_blocked`).
    - Required current password verification (or recent 15-minute `auth.password_confirmed_at` session timestamp) before `beginEnrollment`, `regenerateRecoveryCodes`, and `exportPersonalData`.
    - Required current valid TOTP/recovery code (`current_code`) before initiating authenticator replacement, regenerating recovery codes, or disabling 2FA.
    - Added 15-minute expiry (`pending_2fa_started_at`) on pending enrollment secrets.
    - Added `refreshSecuritySession()` to regenerate the current session ID, rotate `remember_token`, and purge all other user sessions from the `sessions` table on password update, 2FA enable/replace, and 2FA disable.
    - Added `POST /account/security/2fa/recovery-codes` (`regenerateRecoveryCodes`) and `POST /account/security/data-export` (`account.data-export.post`).
  - `app/Services/Security/TwoFactorService.php`: Replaced `array_search()` with constant-time `hash_equals()` recovery code verification.
  - `resources/views/account/security.blade.php`: Updated UI forms with current-password confirmation, replacement TOTP verification, recovery-code regeneration, and POST-based NDPA JSON export.
- **Automated Verification:** `test_unverified_2fa_session_cannot_replace_authenticator_or_export_personal_data`, `test_verified_2fa_replacement_requires_password_and_current_code_and_invalidates_other_sessions`, `test_recovery_code_regeneration_and_password_confirmed_ndpa_export` — **PASSED**.

### SEC-03A-02 (High): Payment Provider Bypass & Live-Mode Sandbox Fallback
- **Original Problem:** `PaymentController::initiateOnline()` silently defaulted unrecognized `provider` inputs to `Paystack`. `PaymentService::initiateOnlinePayment()` did not check `config("absid.payments.<provider>.enabled")`, permitting direct POST requests to initiate disabled gateways. Worse, when `PAYMENT_SANDBOX_MODE=false` (live mode) and gateway credentials were missing or placeholder strings, `PaymentService` fell through to the simulated sandbox checkout URL.
- **Source-Code Remediation:**
  - `app/Http/Controllers/Payment/PaymentController.php`: Strictly validates requested online providers against `paystack` and `flutterwave`; rejects invalid/unknown values with an error message (no silent fallback). Hardens `callback()` with provider enablement, credential presence, and HTTP transport exception handling.
  - `app/Services/Finance/PaymentService.php`: Enforces `config("absid.payments.<provider>.enabled")` server-side, validates invoice currency against configured `NGN` and positive `amount_kobo`, enforces `assertLiveProviderCredentials()` whenever `sandbox_mode === false` (never falling back to sandbox checkout), wraps gateway HTTP calls in structured `try/catch`, and prevents rapid duplicate initiation bursts via 30-second idempotent reuse of active initiated attempts.
- **Automated Verification:** `test_payment_provider_security_disabled_invalid_missing_live_credentials_gateway_failure_and_duplicate_request` — **PASSED**.

### SEC-03A-03 (High): Inactive User Active-Session Persistence
- **Original Problem:** Deactivating a user (`is_active = false`) blocked future logins but did not invalidate already-authenticated sessions.
- **Source-Code Remediation:**
  - Created `app/Http/Middleware/EnsureUserIsActive.php` (`active.user` alias in `bootstrap/app.php`), applied across all authenticated route groups (`auth`, `files/private`, `member`, `admin`). Logs `security.inactive_session_terminated`, logs out, invalidates the session, and redirects to `/login`.
  - Updated `OperationsAdminController::toggleUserActive()` to rotate `remember_token` and immediately delete all rows for the user in the `sessions` table upon deactivation.
  - Updated `App\Models\User::$attributes` and `UserFactory` so new accounts explicitly default to `is_active = true`.
- **Automated Verification:** `test_inactive_user_session_terminated_immediately_and_executive_role_revocation_deactivates_appointments` — **PASSED**.

### SEC-03A-04 (High): Executive Role Revocation Leaving Active Appointments Enabled
- **Original Problem:** Removing executive roles via `OperationsAdminController::syncUserRoles()` left existing `ExecutiveAppointment` rows with `is_active = true` (which still surfaced on `/about` and remained active in DB if the role were later adjusted).
- **Source-Code Remediation:**
  - Updated `OperationsAdminController::syncUserRoles()` to clear Spatie permission cache and automatically set `is_active = false, ended_at = today` on all active `ExecutiveAppointment` rows whenever the user no longer holds `applications.endorse`, recording an immutable `governance.executive_appointments_auto_revoked` audit event.
- **Automated Verification:** `test_inactive_user_session_terminated_immediately_and_executive_role_revocation_deactivates_appointments` — **PASSED**.

### SEC-03A-05 (Medium): Private Storage & Access Enforcement for Technical Resource PDFs
- **Original Problem:** `OperationsAdminController::storeResource()` stored `public`-access resource PDFs on the `public` disk even when `is_safety_critical` placed them in `pending_review` status, creating a risk of unapproved safety documents being directly accessible via public storage URLs.
- **Source-Code Remediation:**
  - `OperationsAdminController::storeResource()` now stores **all** technical resource PDFs privately via `PrivateFileService` on the `private` disk with strict PDF MIME validation (`application/pdf`, max 10 MB).
  - `PublicSiteController::resourceDownload()` enforces both `review_status === 'approved' && published_at !== null` (403 for unapproved files except authorized reviewers) and `access_level === 'members_only'` (403 for guests/non-members), with `Cache-Control: private, no-store` on restricted files and `X-Content-Type-Options: nosniff`.
- **Automated Verification:** `test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved` — **PASSED**.

### SEC-03A-06 (Medium): Public Application Tracking Rate Limiting & Audit Log Redaction
- **Original Problem:** Public `/membership?track=` lookups lacked dedicated rate limiting, and `AuditLogService::REDACTED_KEYS` did not explicitly list `recovery_code`, `api_key`, or `authorization`.
- **Source-Code Remediation:**
  - Added per-IP `RateLimiter` protection (15 lookups/minute) in `PublicSiteController::membership()` with a clean non-enumerating throttle message in `resources/views/public/membership.blade.php`.
  - Expanded `AuditLogService::REDACTED_KEYS` with `'recovery_code'`, `'api_key'`, and `'authorization'`.

---

## 3. Additional Security Review Verification (§10)

| Review Control | Status | Verification Notes |
|---|---|---|
| Content Security Policy (`SecurityHeaders.php`) | Verified | Restrictive `default-src 'self'`, `frame-ancestors 'self'`, `base-uri 'self'`, `form-action` limited to `'self'`, Paystack, and Flutterwave; `X-Robots-Tag: noindex, nofollow` on all authenticated/admin paths. Note: `'unsafe-inline'`/`'unsafe-eval'` remain required by Alpine.js/Livewire inline expressions unless strict nonce CSP refactoring is scheduled in a future phase. |
| Sensitive Document Authorization (`SecureFileController.php`) | Verified | All application docs, payment evidence, endorsement docs, and welfare attachments sit on `private` disk and enforce ownership/role checks (tested in `SecurityAndAccessControlTest`). |
| Payment Webhook Integrity | Verified | HMAC-SHA512 (`X-Paystack-Signature`) and `verif-hash` (`hash_equals`) verified with `PaymentWebhookEvent` deduplication. |
| Dependency Vulnerability Audit | Verified | `composer audit --no-interaction` → **0 advisories**. |
| Optional Admin 2FA Policy | Verified | `REQUIRE_ADMIN_2FA=false` remains respected per owner preference while full hardened 2FA is immediately enforced for any enrolled user or when `REQUIRE_ADMIN_2FA=true` is enabled. |
