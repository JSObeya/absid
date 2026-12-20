# Changelog — `absid-membership-portal`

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
