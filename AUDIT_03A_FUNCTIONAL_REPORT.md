# ABSID Audit 03A — Functional Integrity Report

**Release:** `v1.2.0` (Audit 03A — Priority Security Hardening & Functional Integrity Completion)  
**Baseline Release:** `v1.1.1` (Git commit `252f866`)  
**Verification Date:** 2026-12-20  

---

## 1. Functional Gaps Closed

### FUNC-03A-01: Registration Number Format Validation & Concurrency-Safe Sequencing (§3)
- **Original Problem:** `OperationsAdminController::updateSettings()` allowed blank or placeholder-free `reg_number_format` strings (causing an infinite loop inside `RegistrationCompletionService::generateUniqueRegistrationNumber()`). First-row `RegistrationSequence::create()` lacked duplicate-key recovery under concurrent first-of-year registrations, and candidate generation retries were unbounded.
- **Source-Code Changes:**
  - `app/Services/Membership/RegistrationCompletionService.php`:
    - Added `validateRegistrationFormat(string $format): string` enforcing non-empty value, max 64 chars, mandatory `{SEQ}` placeholder, allow-listed placeholders (`{CODE}`, `{YYYY}`, `{SEQ}`), safe characters, and balanced braces.
    - Added `acquireLockedSequenceRow()` catching concurrent `QueryException` race conditions on unique `(category_code, year)` and re-locking cleanly.
    - Bounded sequence collision retries to `MAX_SEQUENCE_RETRIES = 50`, throwing a descriptive `WorkflowException` if exhausted.
  - `app/Http/Controllers/Admin/OperationsAdminController.php` & `resources/views/admin/governance/settings.blade.php`: Server-side validation rejects invalid formats with clear error feedback while preserving all existing issued member registration numbers.
- **Test Evidence:** `test_registration_number_format_validation_bounded_retries_and_concurrent_uniqueness` — **PASSED** (12 rapid transactional allocations on MySQL `absid_portal_testing`, 100% unique).

### FUNC-03A-02: Independent Certificate & ID Card Readiness, Isolated Issuance & Signatory Lifecycle (§4)
- **Original Problem:** `CertificateService::canIssueProductionDocuments()` checked only `certificate` template + signatory. When `certificate` was approved but `id_card` was still unapproved, `RegistrationCompletionService::completeRegistration()` threw `WorkflowException` inside `DB::transaction()`, rolling back verified registration payments and active member records. Signatories also lacked edit, asset replacement, deactivation, and lifecycle history controls.
- **Source-Code Changes:**
  - `app/Services/Document/CertificateService.php`:
    - Implemented independent `isCertificateReady()`, `isIdCardReady(string $applicantType)`, `hasApprovedSignatory()`, `requiresSignatoryAssets()`, and `getDocumentReadinessReport()`.
    - Supported dedicated `id_card_business` templates with explicit approved fallback to `id_card`.
    - Added optional `require_signatory_asset` governance policy toggle requiring private signature images on eligible signatories.
  - `app/Services/Membership/RegistrationCompletionService.php`:
    - Separated post-registration document issuance (`attemptPostRegistrationDocuments()`) from the core `Member` creation transaction so template misconfiguration or PDF errors **never** roll back verified payments or active membership status.
    - Logs `document.issuance_pending` / `document.issuance_failed` audit entries when a document is deferred.
  - `app/Http/Controllers/Admin/MemberAndDocumentAdminController.php` & `resources/views/admin/certificates/index.blade.php`:
    - Added 4-card independent readiness dashboard (Certificate, Individual ID Card, Business ID Card, Authorized Signatories).
    - Added a paginated Pending Credentials Retry Queue with per-document `Retry Certificate` and `Retry ID Card` (`target = all|certificate|id_card`) controls.
    - Added Signatory Edit (`updateSignatory`), private signature & seal replacement, Deactivate/Reactivate (`toggleSignatoryActive`), and Signatory Lifecycle Audit History.
- **Test Evidence:** `test_independent_certificate_and_id_card_readiness_protects_registration_from_document_failures`, `test_signatory_lifecycle_edit_replace_deactivate_and_asset_policy` — **PASSED**.

### FUNC-03A-03: Functional Technical Resource PDF Downloads (§6)
- **Original Problem:** Admin could upload PDFs to Technical Resources, but no download route or button existed on the resource detail page.
- **Source-Code Changes:**
  - `routes/web.php`: Added `GET /resources/{slug}/download` (`resources.download`).
  - `app/Http/Controllers/PublicSite/PublicSiteController.php`: Added `resourceDownload()` enforcing approval status, `members_only` active membership authorization, private-disk streaming (with legacy fallback), sanitized `.pdf` filename, and `Content-Type: application/pdf`.
  - `resources/views/public/resource-show.blade.php`: Added prominent `Download Technical PDF` button and `Members-Only Resource` indicator.
- **Test Evidence:** `test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved` — **PASSED**.

### FUNC-03A-04: Complete CMS Listing Management (§7)
- **Original Problem:** `OperationsAdminController::cmsIndex()` and `resources/views/admin/operations/cms.blade.php` truncated listings to `take(8)` / `limit(20)` without search, status filtering, pagination, editing, draft previews, unpublishing, archiving, or FAQ reordering.
- **Source-Code Changes:**
  - `app/Http/Controllers/Admin/OperationsAdminController.php`, `routes/web.php`, `resources/views/admin/operations/cms.blade.php`:
    - Added global search (`q`) and status filtering (`status`) across Posts, Pages, and FAQs.
    - Replaced truncated slices with independent paginators (`posts_page`, `pages_page`, `faqs_page`, `enquiries_page`, `tickets_page`).
    - Added inline editing (`updatePost`, `updatePage`, `updateFaq`), draft preview routes (`previewPost`, `previewPage` with non-public preview banners), `unpublish`, `archive`, and transactional FAQ `reorder` (`up`/`down`) while preserving `cms.publish` authorization and `HtmlSanitizerService`.
  - Bonus defect resolved during verification: Fixed latent Blade `@section('meta_description', null)` output-buffer leak on `resources/views/public/news-show.blade.php` and `resources/views/public/page.blade.php` when `meta_description` and `excerpt` were both null.
- **Test Evidence:** `test_full_cms_management_search_filter_pagination_edit_preview_unpublish_archive_and_faq_reorder` — **PASSED**.

### FUNC-03A-05: Filtered CSV Report Exports (§8)
- **Original Problem:** CSV exports in Members, Applications, and Finance ignored active date, category, status, provider, and search query filters.
- **Source-Code Changes:**
  - `AdminDashboardController::exportMembersCsv()`: Applies `from`, `to`, `category_id`, `status`, and `q`.
  - `ApplicationAdminController::exportCsv()`: Applies `from`, `to`, `category_id`, `status`, and `q`.
  - `FinanceAdminController::exportCsv()`: Applies `from`, `to`, `status`, `provider`, `type`, and `category_id`.
  - `resources/views/admin/dashboard.blade.php`, `admin/applications/index.blade.php`, `admin/finance/index.blade.php`: Forward `request()->query()` to all CSV export routes.
- **Test Evidence:** `test_filtered_csv_exports_match_applied_filters_for_members_applications_and_finance` — **PASSED**.

### FUNC-03A-06: Queued After-Commit Notification Reliability (§9)
- **Original Problem:** `PortalEventNotification` ran synchronously inside database transactions, risking transaction rollbacks during SMTP timeouts/outages.
- **Source-Code Changes:**
  - `app/Notifications/PortalEventNotification.php`: Implements `ShouldQueue`, configures `$this->afterCommit()` in constructor, sets `$tries = 3`, exponential `backoff()` (`[15, 60, 180]`), and structured `failed(Throwable $exception)` logging.
  - `RegistrationCompletionService`, `PaymentService`, and `ApplicationWorkflowService`: Dispatch notifications via `DB::afterCommit()` + `try/catch` fault-isolated wrappers so email delivery failures can never abort or roll back verified payments or completed registrations.
  - Preserves Hostinger-compatible database queues (`QUEUE_CONNECTION=database` + cron `queue:work --stop-when-empty`).
- **Test Evidence:** `test_portal_event_notification_is_queued_after_commit_and_mail_failure_never_rolls_back_registration` — **PASSED**.

---

## 2. Constitutional Rules Integrity Confirmed

All three existing full-journey tests (`FullMembershipJourneysTest`) continue to pass without regression:
- Professional (`PRO`): ₦2,000 non-refundable application fee + ₦10,000 post-approval registration fee.
- Associate (`ASS`): ₦3,000 non-refundable application fee + ₦10,000 post-approval registration fee.
- Honorary (`HON`): ₦5,000 non-refundable application fee + recorded General Body conferral + ₦10,000 post-approval registration fee.
- Two distinct active Executive Council endorsements strictly required and separate from Executive Council approval.
- Zero unauthorized annual dues, renewal fees, or expiration dates.
