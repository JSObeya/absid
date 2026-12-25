# Changelog — `absid-membership-portal`

## [1.3.1] — 2026-12-25 (03A/03B Integrity Audit, Bugfixes & Security Patch)

### Fixed & Updated
- **Security Advisory (`DEF-32`):** Upgraded `league/commonmark` (`2.10.15 => 2.11.5`) resolving `GHSA-3jp3-hwvj-8g9p` (`composer audit` returns 0 advisories).
- **Local Migrations (`DEF-31`):** Applied all 11 additive 03B migrations (`2026_12_21_000001`..`2026_12_22_000005`) to local development database `absid_portal` (23/23 Ran).
- **Announcements Lazy-Load Fix (`DEF-33`):** Added `$user->loadMissing('member.category')` in `Announcement::scopeVisibleTo()` preventing `LazyLoadingViolationException` for active members.
- **News Author Filter (`DEF-34`):** Wired `whereHas('author', ...)` filtering in `PublicSiteController::newsIndex()` and added the Author input in `resources/views/public/news.blade.php`.
- **Homepage Hero Fallbacks (`DEF-35`):** Replaced `??` with `!empty(...)` in `resources/views/public/home.blade.php` so blank hero settings safely fall back to default labels and routes.
- **Revision Diffs, Image Scaling & Casts (`DEF-36`):** Guarded non-scalar revision fields in `history.blade.php` and `review.blade.php`, added `imagescale() === false` check in `GalleryImageService`, added `indexable`/`archived_at` model casts, and committed finalized Quill editor & mobile resources filter updates (`resources/js/editor.js`, `resources/views/public/resources.blade.php`, `public/build/*`).
- **Verification:** Added regression test in `CmsWorkflowTest` — full suite **49 passed (724 assertions)**, clean Vite production build.

## [1.2.0] — 2026-12-20 (Audit 03A — Priority Security Hardening & Functional Integrity Completion)

### Security Hardening
- **`DEF-21` (2FA & Account Security):** Moved `/account/security*` routes behind `['auth', 'active.user', '2fa']` with rate limiting; blocked unverified 2FA sessions from replacing authenticators or exporting NDPA data; enforced current-password confirmation and current-2FA verification before authenticator replacement, recovery-code regeneration (`POST /account/security/2fa/recovery-codes`), and 2FA disablement; added constant-time `hash_equals()` recovery matching; invalidated other active DB sessions and rotated `remember_token` on password/2FA changes.
- **`DEF-24` (Payment Provider Security):** Rejected invalid/unknown payment providers (removed silent Paystack fallback); enforced server-side `enabled` flags for Paystack & Flutterwave; prevented live mode from falling back to sandbox checkout when credentials are missing/placeholder; hardened gateway error handling and added 30-second idempotent duplicate initiation guard.
- **`DEF-29` (Session & Governance Guards):** Added `EnsureUserIsActive` middleware (`active.user`) to terminate deactivated user sessions immediately; purged DB sessions on user deactivation; automatically deactivated active `ExecutiveAppointment` rows when `applications.endorse` permission is revoked via role sync; rate-limited public `/membership?track=` lookups; expanded `AuditLogService` redaction keys.

### Functional Integrity
- **`DEF-22` (Registration Number Integrity):** Added strict `RegistrationCompletionService::validateRegistrationFormat()` (mandatory `{SEQ}`, allow-listed placeholders), race-safe first-row `RegistrationSequence` initialization, and bounded retry cap (`MAX_SEQUENCE_RETRIES = 50`).
- **`DEF-23` (Certificate & ID Card Readiness + Signatories):** Added independent `isCertificateReady()`, `isIdCardReady()`, `getDocumentReadinessReport()`, and optional `require_signatory_asset` policy; decoupled post-registration document issuance from the core member registration transaction with an Admin Pending Credentials Retry Queue (`target=certificate|id_card|all`); added signatory edit, private signature/seal replacement, deactivate/reactivate toggle, and lifecycle audit history.
- **`DEF-25` (Technical Resource Downloads):** Stored all uploaded resource PDFs on `private` disk and added `GET /resources/{slug}/download` with approval status and active-member authorization plus download button on `resource-show.blade.php`.
- **`DEF-26` & `DEF-30` (Full CMS Listing Management):** Replaced 8-item slices with full search, status filtering, independent pagination, inline editing, draft previews, publish/unpublish/archive controls, and transactional FAQ reordering; fixed latent Blade `@section('meta_description', null)` output-buffer leak on `news-show.blade.php` and `page.blade.php`.
- **`DEF-27` (Filtered Report Exports):** Applied active query filters (`from`, `to`, `category_id`, `status`, `provider`, `type`, `q`) across Members, Applications, and Finance CSV exports.
- **`DEF-28` (Notification Reliability):** Upgraded `PortalEventNotification` to `ShouldQueue` with `$this->afterCommit()`, retry backoff, and failure logging, and isolated all workflow/payment/registration notification dispatches so SMTP errors can never roll back committed records.
- **Verification:** Added 12 targeted regression tests in `tests/Feature/Audit/SecurityHardening03ATest.php` (total: **36 passed, 492 assertions**).

## [1.1.1] — 2026-12-20 (Audit 02 Pass-2 Verification & UI Completeness Closure)

### Fixed & Added
- **`DEF-17` (Payments UI):** Added configurable Flutterwave online checkout button alongside Paystack in `resources/views/member/invoices.blade.php` when `FLUTTERWAVE_ENABLED=true`.
- **`DEF-18` (Admin CMS UI):** Added existing Articles (Posts), CMS Pages, and FAQs listings with inline Publish and Hide/Publish toggle controls in `resources/views/admin/operations/cms.blade.php`.
- **`DEF-19` (Admin Certificates):** Added draft `AuthorizedSignatory` Approve route/button (`admin.certificates.signatories.approve`) and Admin Certificate PDF Preview route/link (`admin.certificates.preview`).
- **`DEF-20` (Admin Pagination):** Added missing `->links()` pagination controls across all 7 paginated Admin views (`directory`, `certificates`, `training`, `resources`, `partners`, `welfare`, `users`).
- **Regression Tests:** Expanded `GapClosureVerificationTest` to assert `DEF-17`, `DEF-18`, and `DEF-19`.

## [1.1.0] — 2026-12-18 (Post-Implementation Audit 02 & Gap Closure)

### Fixed & Added
- **`DEF-01` (Core):** Removed PHP `static` cache on `$sharedBranding` in `AppServiceProvider` so System Settings changes take effect immediately.
- **`DEF-02` (Payments):** Completed Flutterwave checkout initiation (`PaymentService`) and server-side redirect verification (`PaymentController::callback`).
- **`DEF-03` (Finance Admin):** Added 6-criteria payment filter bar, inline manual bank transfer rejection form, and auditable financial adjustment recording UI to `admin/finance/index.blade.php`.
- **`DEF-04` (Certificates & ID Cards):** Added Admin manual Issue/Reissue UI, inline PDF certificate preview (`member.certificates.preview`), and downloadable ID-1 SVG image card endpoint (`member.id-cards.image`).
- **`DEF-05` (Governance):** Added Executive Appointment deactivate/reactivate toggle (immediately revoking endorsement authority) and User account active/inactive toggle.
- **`DEF-06` (CMS & Support):** Added Admin Media Gallery upload (with mandatory WCAG `alt_text`), FAQ management, Post/Page publish actions, Contact Enquiry resolution, and Admin Support Ticket replies.
- **`DEF-07` & `DEF-08` (Resources & Partners):** Added safety-critical resource technical approval action + PDF uploads, and Partnership Activity / private MOU logging UI.
- **`DEF-09` (Applications):** Implemented `ApplicationWorkflowService::withdrawApplication()` + applicant Withdraw button, and added application fee ledger & Honorary nomination citation panels on Admin review screen.
- **`DEF-10` (Account & NDPA):** Added account profile/email notification preference editing and NDPA personal data JSON export (`/account/security/data-export`).
- **`DEF-11` & `DEF-12` (Training & Analytics):** Auto-generated `training_fee` invoices for paid programmes; added Total Applicants, Outstanding Invoices, Registration Revenue KPIs, and `/admin/applications/export.csv`.
- **`DEF-13` (Error Pages):** Created branded accessible ABSID error pages (`403`, `404`, `419`, `429`, `500`, `503`).
- **`DEF-14` & `DEF-15` (Packaging & Settings):** Pinned explicit caret version constraints in `composer.json` (zero `composer validate` warnings), added logo upload in System Settings, and added `is_featured` toggle in Admin Directory moderation.
- **`DEF-16` (QA & Documentation):** Added `RoleMatrixAuthorizationTest` (all 12 roles), `FullMembershipJourneysTest` (complete 23-step `PRO`, `ASS`, and `HON` journeys), `GapClosureVerificationTest`, and all 14 Audit 02 deliverables (`REQUIREMENTS_AUDIT.md`, `FUNCTIONAL_AUDIT_REPORT.md`, `DATABASE_AUDIT_REPORT.md`, `SECURITY_AUDIT_REPORT.md`, `MEMBERSHIP_WORKFLOW_TEST_REPORT.md`, `PAYMENT_AUDIT_REPORT.md`, `UI_UX_AUDIT_REPORT.md`, `HOSTINGER_COMPATIBILITY_REPORT.md`, `GAP_CLOSURE_PLAN.md`, `DEFECT_REGISTER.md`, `TEST_RESULTS.md`, `PRODUCTION_READINESS_REPORT.md`, `KNOWN_ISSUES.md`, `CHANGELOG.md`).

## [1.0.0] — 2026-12-18

### Added
- Initial complete 10-phase implementation of the ABSID Website and Membership Management System (`absid-membership-portal`), initial Hostinger deployment (`https://absid.org`), and automated push/pull/deploy workflow (`scripts/push-and-deploy.ps1`, `scripts/pull.ps1`, `scripts/deploy.sh`).


## 03B local development • 2026-12-21

Independent 03A corrections cover sandbox gating, provider and reference checks, registration sequence locking and protected PDFs. Local CMS changes include overview, Quill, history, scheduling, layout drafts, media controls, technical decision records, bookmarks, announcement audiences, metadata and filtered reports. No deployment.
