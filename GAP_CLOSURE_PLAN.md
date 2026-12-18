# Gap Closure Plan — `absid-membership-portal`

## Prioritized Corrective Implementation Plan

### Priority 1 — High-Severity Security, Integrity & Financial Fixes
1. **Fix `AppServiceProvider` Branding Cache (`DEF-01`):** Remove PHP `static` variable so System Settings changes take effect immediately across requests and tests.
2. **Complete Flutterwave Online Gateway (`DEF-02`):** Add Flutterwave checkout initiation in `PaymentService` and server-side `/v3/transactions/{id}/verify` handling in `PaymentController::callback()`.
3. **Complete Admin Finance Reconciliation UI (`DEF-03`):** Add multi-criteria filter bar (status, provider, invoice type, date range), manual transfer rejection with reason, and auditable financial adjustment recording UI.
4. **Complete Certificate & ID Card Issuance, Preview & Image Download (`DEF-04`):** Add Admin manual Issue/Reissue UI, inline PDF preview routes, and downloadable ID-1 SVG image card endpoint.

### Priority 2 — Medium-Severity Functional & Governance Gaps
5. **Governance & User Controls (`DEF-05`):** Add Executive Appointment deactivation/reactivation (immediately revoking endorsement eligibility) and User account active/inactive toggle.
6. **Complete CMS, Media Gallery, FAQs & Support Tickets (`DEF-06`):** Add Admin Media Gallery upload, FAQ CRUD, Page/Post publish toggles, Contact Enquiry resolution, and Admin Support Ticket reply workflow.
7. **Technical Resources & Partnerships (`DEF-07`, `DEF-08`):** Add Safety-Critical Resource approval action + PDF upload; add Partnership Activity logging UI.
8. **Application Withdrawal & Admin Review Visibility (`DEF-09`):** Add `ApplicationWorkflowService::withdrawApplication()` + applicant Withdraw button; display invoices/payments and Honorary citation on Admin Application review page.
9. **Account Profile, Notification Preferences & NDPA Data Export (`DEF-10`):** Add name/phone update, email notification toggle, and downloadable personal data JSON export.
10. **Paid Training Invoicing, Executive KPIs & Exports (`DEF-11`, `DEF-12`):** Auto-issue `training_fee` invoices for paid programmes; add `total_applicants`, `outstanding_invoices_count`, `registration_revenue_kobo`, and Applications CSV export.
11. **Accessible Branded Error Pages (`DEF-13`):** Implement custom `403`, `404`, `419`, `429`, `500`, `503` Blade templates.

### Priority 3 — Low-Severity Polish, Packaging & Comprehensive QA
12. **Composer Constraints & Settings Polish (`DEF-14`, `DEF-15`):** Pin exact caret constraints in `composer.json` (zero `composer validate` warnings), add logo upload to System Settings, and add `is_featured` toggle to Admin Directory moderation.
13. **Exhaustive Automated & Regression Test Expansion (`DEF-16`):**
    - `Tests\Feature\Security\RoleMatrixAuthorizationTest` covering all 12 roles individually.
    - `Tests\Feature\Membership\FullMembershipJourneysTest` simulating complete end-to-end journeys for Professional (₦2,000 + ₦10,000), Associate (₦3,000 + ₦10,000), and Honorary (₦5,000 + General Body conferral + ₦10,000).
    - `Tests\Feature\Audit\GapClosureVerificationTest` testing every single closed defect (withdrawal, Flutterwave verification, safety resource approval, executive appointment deactivation, support ticket replies, media/FAQ/CMS actions, ID card SVG image download, NDPA data export, error pages, and Applications CSV export).
14. **Verification & Final Reports:** Run `php artisan test`, `composer validate`, `composer audit`, `npm run build`, and live browser verification, then finalize all 14 required audit & readiness reports.
