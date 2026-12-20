# ABSID Audit 03A — Implementation Plan

**Project:** Association of Benue Solar Installers and Dealers (ABSID) Website and Membership Management System (`absid-membership-portal`)  
**Baseline Release:** `v1.1.1` (Git commit `252f866`)  
**Target Release:** `v1.2.0` (Audit 03A Security Hardening & Functional Integrity Completion)  
**Environment:** Local Windows Laragon (PHP 8.5.6 CLI / `config.platform.php: 8.3.38`, MySQL 8.4.3, isolated `absid_portal_testing` DB) — **no automatic production deployment**

---

## 1. Independent Verification Summary

Every item raised in **ABSID MASTER PROMPT 03A** was independently verified against the `v1.1.1` source tree prior to editing:

| Area | Prompt Section | Independent Finding | Confirmed Severity |
|---|---|---|---|
| **2FA & Account Security** | §2 | `/account/security*` routes sit under `auth` without `2fa` middleware, allowing a logged-in user with 2FA enabled (before completing `/two-factor/challenge`) to call `POST /account/security/2fa/begin` + `confirm` to replace their authenticator or download NDPA personal data via `GET /account/security/data-export`. Missing current-password confirmation, current-2FA check for replacement, recovery-code regeneration, constant-time recovery matching, other-session invalidation, and rate limiting. | **Critical** |
| **Registration Number Integrity** | §3 | `OperationsAdminController::updateSettings()` accepts empty/invalid `reg_number_format` without requiring `{SEQ}`. `RegistrationCompletionService::generateUniqueRegistrationNumber()` has an unbounded `do/while` loop (infinite loop risk if `{SEQ}` is omitted) and non-race-safe first-row `RegistrationSequence::create()`. | **High** |
| **Certificate & ID Card Readiness** | §4 | `CertificateService::canIssueProductionDocuments()` checks only the `certificate` template + signatory. In `RegistrationCompletionService::completeRegistration()`, if `certificate` is approved while `id_card` / `id_card_business` is unapproved, `issueIdCard()` throws `WorkflowException` inside `DB::transaction()`, rolling back verified registration fee payments and member creation. Signatories also lack edit/replace/deactivate/history controls. | **High** |
| **Payment Provider Security** | §5 | `PaymentController::initiateOnline()` silently defaults unknown/invalid `provider` values to `Paystack`. `PaymentService::initiateOnlinePayment()` does not enforce `config("absid.payments.<provider>.enabled")` and falls through to sandbox checkout even when `PAYMENT_SANDBOX_MODE=false` if live credentials are missing/placeholder. | **High** |
| **Technical Resource Downloads** | §6 | `OperationsAdminController::storeResource()` uploads PDFs (storing public-access PDFs on `public` disk even when `pending_review` safety-critical), but there is no download controller route and no download button on `resources/views/public/resource-show.blade.php`. | **Medium** |
| **CMS Listing Management** | §7 | `OperationsAdminController::cmsIndex()` and `admin/operations/cms.blade.php` truncate posts/pages/FAQs to `take(8)` / `limit(20)` without search, status filters, pagination, editing, draft previews, unpublishing, archiving, or FAQ reordering. | **Medium** |
| **Filtered Report Exports** | §8 | `AdminDashboardController::exportMembersCsv()`, `ApplicationAdminController::exportCsv()`, and `FinanceAdminController::exportCsv()` export unfiltered tables instead of honoring active `from`, `to`, `category_id`, `status`, `provider`, `type`, and `q` query filters. | **Medium** |
| **Notification Reliability** | §9 | `PortalEventNotification` uses `Queueable` without `implements ShouldQueue` or `$afterCommit = true`. Synchronous SMTP failures inside `DB::transaction()` can abort verified payment or registration completion transactions. | **High** |
| **Additional Security Review** | §10 | Deactivated users (`is_active = false`) retain active sessions until expiry; removing `applications.endorse` roles via `syncUserRoles()` leaves active `ExecutiveAppointment` rows enabled; public application tracker `/membership?track=` lacks explicit throttling; `AuditLogService` should redact `recovery_code`. | **High / Medium** |

---

## 2. Workstream Implementation Plan

### Workstream A — 2FA, Account Security & Active-Session Enforcement (§2, §10)
- Add `app/Http/Middleware/EnsureUserIsActive.php` (registered as `active.user`) to immediately log out deactivated accounts, invalidate sessions, and log `security.inactive_session_terminated`.
- Move `/account/security*` routes behind `['auth', 'active.user', '2fa']` with targeted rate limiting (`throttle:6,1` on sensitive mutations/exports) while preserving initial 2FA enrollment for non-2FA accounts.
- Update `TwoFactorController`:
  - Block any unverified 2FA session in depth (`hasTwoFactorEnabled() && ! session('two_factor_verified')`).
  - Require recent password confirmation (or submitted `current_password`) before `beginEnrollment`, `confirmEnrollment` replacement, `disable`, `regenerateRecoveryCodes`, and `exportPersonalData`.
  - Require current 2FA code (`current_code`) before replacing an existing authenticator, disabling 2FA, or regenerating recovery codes.
  - Add `POST /account/security/2fa/recovery-codes` and `POST /account/security/data-export` (plus password-confirmed GET fallback).
  - Regenerate session ID, rotate `remember_token`, and purge other sessions in the `sessions` table on password change, 2FA enrollment/replacement, and 2FA disablement.
- Harden `TwoFactorService::verifyOrConsumeRecoveryCode()` to use constant-time `hash_equals()` matching.
- Update `resources/views/account/security.blade.php` with password confirmation, authenticator replacement, recovery-code regeneration, and NDPA export confirmation forms.
- Expand `AuditLogService::REDACTED_KEYS` with `recovery_code`, `authorization`, and `api_key`.

### Workstream B — Registration Number Generation Integrity (§3)
- Add `RegistrationCompletionService::validateRegistrationFormat(string $format): string`:
  - Reject empty formats, formats missing `{SEQ}`, unsupported placeholders, invalid characters, or lengths > 64.
- Apply strict validation in `OperationsAdminController::updateSettings()` and inside `generateUniqueRegistrationNumber()`.
- Make first-row `RegistrationSequence` initialization concurrency-safe (`try { create } catch (QueryException) {}` followed by `lockForUpdate()`).
- Enforce a bounded retry ceiling (`MAX_SEQUENCE_RETRIES = 50`) throwing `WorkflowException` instead of risking an infinite loop.

### Workstream C — Certificate & ID Card Readiness + Signatory Lifecycle (§4)
- Enhance `CertificateService` with independent readiness checks:
  - `isCertificateReady(): bool`
  - `isIdCardReady(string $applicantType = 'individual'): bool`
  - `getDocumentReadinessReport(): array`
  - Optional `require_signatory_asset` system setting (`SystemSetting`) to enforce uploaded private signature images when association policy requires them.
- Refactor `RegistrationCompletionService::completeRegistration()` so verified payment and active `Member` creation are **never** rolled back by document template misconfiguration or PDF failures:
  - Attempt certificate issuance independently if `isCertificateReady()`.
  - Attempt ID card issuance independently if `isIdCardReady($member->applicant_type)`.
  - Log `document.issuance_pending` or `document.issuance_failed` audit entries when either document is deferred.
- Extend `MemberAndDocumentAdminController`, `routes/web.php`, and `resources/views/admin/certificates/index.blade.php`:
  - Independent readiness status panel (Certificate, Individual ID Card, Business ID Card, Approved Signatories).
  - Pending-document queue showing active members missing certificates or ID cards with per-document Retry/Issue controls (`target = all|certificate|id_card`).
  - Signatory edit (name, title, optional replacement signature/seal), deactivate/reactivate toggle, and audit history trail.

### Workstream D — Payment Provider Security & Notification Reliability (§5, §9)
- Tighten `PaymentController::initiateOnline()` & `PaymentService::initiateOnlinePayment()`:
  - Explicitly validate `provider` against `paystack,flutterwave` — reject invalid values (never silently fall back to Paystack).
  - Enforce `config("absid.payments.{$provider->value}.enabled") === true` server-side.
  - Validate invoice currency (`NGN`), ownership, and payment eligibility.
  - Guard against duplicate live/sandbox rapid initiation attempts on the same invoice (reuse or fail cleanly while preserving idempotency).
  - In live mode (`sandbox_mode === false`), require valid non-empty, non-placeholder secret keys and NEVER fall back to sandbox checkout; catch HTTP/connection errors cleanly and mark failed attempts with clear error messages.
  - Validate provider enablement and credentials in `PaymentController::callback()` as well.
- Upgrade `PortalEventNotification`:
  - Implement `Illuminate\Contracts\Queue\ShouldQueue`, set `public bool $afterCommit = true`, `$tries = 3`, `backoff(): array`, and `failed(\Throwable $e)` logging.
- Wrap notification dispatches in `RegistrationCompletionService`, `PaymentService`, and `ApplicationWorkflowService` with safe try/catch logging so email/queue transport failures can never roll back completed registrations or verified payments.

### Workstream E — Technical Resource Downloads, Full CMS Management, Filtered Reports & Governance Guards (§6, §7, §8, §10)
- **Resource Downloads (§6):**
  - Store all newly uploaded technical resource PDFs on the `private` disk in `OperationsAdminController::storeResource()` (with fallback read support for any legacy `public` disk paths).
  - Add `GET /resources/{slug}/download` (`PublicSiteController::resourceDownload`) enforcing `review_status === 'approved'` + `published_at !== null`, `members_only` active-member check (403 for guests/applicants, allowed for active members or `resources.manage`), safe filename sanitization, and `Content-Type: application/pdf`.
  - Render clear download button / access notice in `resources/views/public/resource-show.blade.php`.
- **Full CMS Management (§7):**
  - Upgrade `OperationsAdminController::cmsIndex()` with query filters (`q`, `status`) and independent pagination (`posts_page`, `pages_page`, `faqs_page`, `enquiries_page`, `tickets_page`).
  - Add edit/update, unpublish, archive, and draft preview routes for Posts and Pages, plus edit/update and `moveUp`/`moveDown` sort-order reordering for FAQs.
  - Update `resources/views/admin/operations/cms.blade.php` with search/filter bars, full paginated tables, inline edit drawers, preview links, publish/unpublish/archive buttons, and FAQ reorder arrows while preserving `cms.publish` gates and `HtmlSanitizerService`.
- **Filtered Exports (§8):**
  - Apply `from`, `to`, `category_id`, `status`, `q` filters to `AdminDashboardController::exportMembersCsv()` and `ApplicationAdminController::exportCsv()`.
  - Apply `status`, `provider`, `type`, `category_id`, `from`, `to` filters to `FinanceAdminController::exportCsv()`.
  - Pass `request()->query()` on all export links in `admin/dashboard.blade.php`, `admin/applications/index.blade.php`, and `admin/finance/index.blade.php`.
- **Additional Security Hardening (§10):**
  - Rate-limit public application tracking lookups on `/membership?track=...` (`RateLimiter`) while keeping zero PII exposure.
  - Automatically deactivate active `ExecutiveAppointment` rows in `OperationsAdminController::syncUserRoles()` when a user no longer holds `applications.endorse` permission, and log `governance.executive_appointments_auto_revoked`.
  - Revoke other sessions when `toggleUserActive()` deactivates a user.

---

## 3. Verification & Documentation Plan (§11, §12)

1. Add comprehensive regression test suite `tests/Feature/Audit/SecurityHardening03ATest.php` covering all 9 workstreams, including concurrent-style multi-registration sequence integrity on isolated MySQL `absid_portal_testing`.
2. Run full verification suite:
   - `php artisan test`
   - `php artisan route:list`
   - `php artisan migrate:status`
   - `composer validate --no-check-publish`
   - `composer audit --no-interaction`
   - `npm run build`
3. Attempt browser verification if Chrome DevTools debugging is active; otherwise record actual environment status transparently.
4. Author all 5 new Audit 03A reports and update the 6 living project reports.
5. Commit cleanly on local Git branch without deploying to Hostinger until user authorization is granted.
