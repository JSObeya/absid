# Functional Audit Report — `absid-membership-portal`

**Audit Date:** 2026-12-18  
**Scope:** End-to-end functional inspection of all 30 application modules, 151+ routes, controllers, services, forms, filters, search boxes, downloads, exports, and administrative actions.

---

## 1. What Was Inspected
Every route in `routes/web.php`, all 10 controllers across Public, Auth, Member, Payment, SecureFile, and Admin namespaces, all 7 domain services, and all Blade views were audited against Master Prompt 01 & Audit Prompt 02.

## 2. Expected vs. Actual Baseline Behaviour & Defects Closed

| Module Area | Baseline Finding | Corrective Change Implemented | Verification Result |
|---|---|---|---|
| **Public Website & Settings** | `AppServiceProvider` stored `$sharedBranding` in a PHP `static` variable causing stale settings across requests/tests (`DEF-01`); default Laravel error templates (`DEF-13`) | Removed PHP `static` cache (uses `SystemSetting` cache invalidated on write); created accessible ABSID error pages (`403`, `404`, `419`, `429`, `500`, `503`) | Verified via `GapClosureVerificationTest` |
| **Membership Application** | `Withdrawn` status lacked `withdrawApplication()` service method & UI button; Admin review view lacked invoice/payment ledger & Honorary citation display (`DEF-09`) | Added `ApplicationWorkflowService::withdrawApplication()`, applicant Withdraw button with confirmation, and invoice ledger + Honorary citation panels on Admin review screen | Verified via `GapClosureVerificationTest` & `FullMembershipJourneysTest` |
| **Certificates & ID Cards** | Admin Certificates page lacked manual Issue/Reissue UI form; lacked inline PDF preview & ID card image download (`DEF-04`) | Added manual Issue/Reissue UI, inline PDF preview (`member.certificates.preview`), and downloadable ID-1 SVG card (`member.id-cards.image`) | Verified via `FullMembershipJourneysTest` |
| **Finance Administration** | Finance Admin lacked filter bar, manual transfer rejection UI, and financial adjustment UI despite backend routes (`DEF-03`) | Added 6-field filter bar (status, provider, type, date range), inline Reject form, and auditable Adjustment form | Verified via `PaymentIntegrityTest` & `GapClosureVerificationTest` |
| **CMS, Media, FAQs & Support** | Missing Media Gallery upload UI, FAQ creation/toggle UI, Post/Page publish toggles, Enquiry resolution, and Admin Support Ticket replies (`DEF-06`) | Implemented full Media Gallery upload (with WCAG `alt_text`), FAQ management, publish toggles, Enquiry resolution, and Support Ticket admin replies | Verified via `GapClosureVerificationTest` |
| **Technical Resources & Partners** | Safety-critical resources had no Admin Approve button/route or PDF upload (`DEF-07`); `partnership_activities` lacked UI (`DEF-08`) | Added `admin.resources.approve` (gated on `resources.approve_safety`), PDF upload, and `admin.partners.activities.store` with private MOU upload | Verified via `GapClosureVerificationTest` |
| **Training & Executive Dashboard** | Paid training events didn't auto-issue `training_fee` invoice (`DEF-11`); Dashboard lacked Total Applicants, Outstanding Invoices, Registration Revenue & Applications CSV export (`DEF-12`) | Wired `InvoiceService::createTrainingFeeInvoice()` on paid registration; expanded `DashboardAnalyticsService`, KPI cards, and `/admin/applications/export.csv` | Verified via `GapClosureVerificationTest` |
| **Account, NDPA & Governance** | Missing user profile/notification preferences & NDPA personal data export (`DEF-10`); missing Executive Appointment deactivation & User active toggle (`DEF-05`); missing logo upload & Directory featured toggle (`DEF-15`) | Added profile/notification form + JSON NDPA export, appointment & user toggles, logo upload in Settings, and `is_featured` toggle in Admin Directory | Verified via `GapClosureVerificationTest` |
| **Pass-2 UI Completeness** | Missing Flutterwave pay button on Member Invoices (`DEF-17`), missing existing Post/Page/FAQ publish/toggle lists in Admin CMS (`DEF-18`), missing Approve Signatory & Admin PDF Preview (`DEF-19`), missing `->links()` pagination on 7 Admin views (`DEF-20`) | Implemented Flutterwave checkout selector, full CMS publish/toggle lists, Signatory approval + Admin Certificate PDF preview, and `->links()` across all 7 paginated Admin views | Verified via `GapClosureVerificationTest` |

## 3. Interactive Elements Check
- Zero dead placeholder buttons or dummy hardcoded stats remain.
- Unconfirmed association details (physical address, phone, email, bank account, welfare policy, certificate templates/signatories) remain cleanly gated/hidden until formally populated and approved by ABSID leadership.

## 4. Outstanding Limitations & Management Decisions
- Live SMTP, live Paystack/Flutterwave keys, official ABSID logo/contact details, signatory images, and welfare policy ratification remain pending ABSID management input.
