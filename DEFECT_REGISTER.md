# Defect Register — `absid-membership-portal`

**Audit Reference:** Post-Implementation Audit 02 (Checkpoint `pre-audit-02` → Post-Closure Verification)

| ID | Severity | Module | Defect / Gap Description | Status | Verification Evidence |
|---|---|---|---|---|---|
| **DEF-01** | High | Public / Core | `AppServiceProvider` cached `$sharedBranding` in PHP `static` variable causing stale branding/contact values | **Resolved & Verified** | `GapClosureVerificationTest::test_def01_*` |
| **DEF-02** | High | Payments | Flutterwave online initiation & server-side callback verification (`/payments/callback/flutterwave`) incomplete | **Resolved & Verified** | `GapClosureVerificationTest::test_def02_*` |
| **DEF-03** | High | Finance Admin | Missing Finance Admin filter bar, manual payment reject form, and financial adjustment UI | **Resolved & Verified** | `admin/finance/index.blade.php` + `PaymentIntegrityTest` |
| **DEF-04** | High | Certificates & ID Cards | Missing Admin manual Issue/Reissue UI, inline PDF preview route, and ID-1 SVG image download | **Resolved & Verified** | `FullMembershipJourneysTest` (PDF download, PDF preview, SVG image) |
| **DEF-05** | Medium | Governance / RBAC | Missing Executive Appointment deactivate/reactivate & User account active/inactive toggle | **Resolved & Verified** | `GapClosureVerificationTest` (`canEndorseApplications()` revoked) |
| **DEF-06** | Medium | CMS, Media & Support | Missing Media Gallery upload UI, FAQ creation/toggle, Post/Page publish actions, Enquiry resolution, and Support Ticket replies | **Resolved & Verified** | `GapClosureVerificationTest` |
| **DEF-07** | Medium | Technical Resources | Missing Admin safety-critical resource approval route/UI and PDF upload | **Resolved & Verified** | `GapClosureVerificationTest` (`pending_review` → `approved`) |
| **DEF-08** | Medium | Partnerships | `partnership_activities` table lacked UI/route for logging engagement/MOU records | **Resolved & Verified** | `GapClosureVerificationTest` |
| **DEF-09** | Medium | Applications | Missing `withdrawApplication()` service/UI and Admin review invoice/Honorary citation display | **Resolved & Verified** | `GapClosureVerificationTest` + `admin/applications/show.blade.php` |
| **DEF-10** | Medium | Account & NDPA Privacy | Missing profile/notification preferences form and NDPA personal data JSON export | **Resolved & Verified** | `GapClosureVerificationTest` (`account.data-export` JSON) |
| **DEF-11** | Medium | Training | Paid training events did not auto-create `training_fee` invoice on logged-in registration | **Resolved & Verified** | `GapClosureVerificationTest` |
| **DEF-12** | Medium | Admin Dashboard | Missing Total Applicants, Outstanding Invoices, Registration Revenue KPIs & Applications CSV export | **Resolved & Verified** | `DashboardAnalyticsService` + `GapClosureVerificationTest` |
| **DEF-13** | Medium | UI / Error Handling | Default Laravel error pages used instead of branded accessible ABSID error pages | **Resolved & Verified** | `resources/views/errors/{403,404,419,429,500,503}.blade.php` + `GapClosureVerificationTest` |
| **DEF-14** | Low | Packaging | `composer validate` reported 4 unbound `*` constraints | **Resolved & Verified** | `composer.json` pinned (`^3.1`, `^6.0`, `^4.4`, `^8.6`) + lock refreshed |
| **DEF-15** | Low | Settings & Directory | Missing official logo upload in System Settings and `is_featured` toggle in Admin Directory | **Resolved & Verified** | `admin/governance/settings.blade.php` & `admin/directory/index.blade.php` |
| **DEF-16** | Medium | QA / Test Coverage | Needed explicit 12-role RBAC test matrix and complete 23-step `PRO`/`ASS`/`HON` E2E tests | **Resolved & Verified** | `RoleMatrixAuthorizationTest` + `FullMembershipJourneysTest` |
| **DEF-17** | Medium | Payments UI | Member Invoices page rendered only Paystack checkout button even when `FLUTTERWAVE_ENABLED=true` | **Resolved & Verified** | `member/invoices.blade.php` + `GapClosureVerificationTest` |
| **DEF-18** | Medium | Admin CMS UI | Admin CMS rendered Post/Page/FAQ creation forms without listing existing Posts, Pages, and FAQs with their Publish / Toggle buttons | **Resolved & Verified** | `admin/operations/cms.blade.php` + `GapClosureVerificationTest` |
| **DEF-19** | Medium | Admin Certificates | Draft signatories had no Admin Approve button/route, and Issued Certificates list had no Admin PDF Preview link | **Resolved & Verified** | `MemberAndDocumentAdminController`, `admin/certificates/index.blade.php` + `GapClosureVerificationTest` |
| **DEF-20** | Medium | Admin Pagination | 7 paginated Admin views (`directory`, `certificates`, `training`, `resources`, `partners`, `welfare`, `users`) omitted `->links()` pagination rendering | **Resolved & Verified** | Added `->links()` to all 7 Admin views |

**Open Critical / High Defects:** `0`
**Total Defects Identified & Closed Across Audit 02:** `20`
