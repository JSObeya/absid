# Test Plan — `absid-membership-portal`

## 1. Test Strategy

- **Framework:** PHPUnit 12 via `php artisan test`
- **Database Isolation:** Dedicated testing database (`absid_portal_testing` / SQLite `:memory:` or MySQL `RefreshDatabase` transaction rollback)
- **External Services:** `Mail::fake()`, `Notification::fake()`, `Http::fake()` / sandbox payment gateway adapters — **never** initiate live payments or real bulk messages in automated tests.
- **Browser QA:** Live verification against Laragon / local PHP server across Desktop (1440×900), Tablet (768×1024), and Mobile (390×844) viewports, inspecting console errors, layout responsiveness, light/dark dashboard toggle, and WCAG 2.2 AA contrast/labels.

## 2. Automated Test Suites Covering All 36 Acceptance Criteria

| Test Class | Acceptance Criteria Covered |
|---|---|
| `Tests\Feature\Auth\AuthenticationTest` | #1 Account creation, #2 Email verification, #3 Login, password reset, login throttling, TOTP 2FA |
| `Tests\Feature\Membership\ApplicationWorkflowTest` | #4 Official fees (`PRO` ₦2,000, `ASS` ₦3,000, `HON` ₦5,000), #5 Block form issuance before fee verification, #6 Draft saving/resuming, #7 Private secure document upload validation, #8 Submission & unique reference |
| `Tests\Feature\Membership\EndorsementAndApprovalTest` | #9 Executive role + active appointment check, #10 Prevent duplicate executive endorsements, #11 Prevent approval before 2 distinct endorsements, #12 Prevent auto-approval from endorsements, #13 Invalidate endorsements after material changes, #14 Correction & resubmission, #15 Council decision recording, #16 Honorary General Body conferral requirement |
| `Tests\Feature\Finance\PaymentIntegrityTest` | #17 Block registration fee initiation before approval, #18 Server-side amount & currency (kobo/NGN) validation, #19 Paystack/Flutterwave webhook signature validation, #20 Duplicate callback/webhook idempotency, #29 Prevent unauthorized financial edits (adjustment-only integrity) |
| `Tests\Feature\Membership\RegistrationAndDocumentsTest` | #21 Transaction-safe unique registration number generation (sequential & concurrent), #22 Certificate PDF generation gated on approved templates/signatories, #23 ID-1 card generation, #24 Public QR/token/reg-no verification + rate limiting + zero PII leakage, #25 Certificate revocation & versioned reissuance |
| `Tests\Feature\Security\SecurityAndAccessControlTest` | #26 Private document access authorization (IDOR protection), #27 Public directory consent & admin approval gate, #28 Unauthorized admin access prevention, #30 Welfare confidentiality & approval/disbursement separation |
| `Tests\Feature\Operations\OperationsAndCmsTest` | #31 Accurate DB-driven dashboard metrics (zero fabricated stats), #32 Report generation & CSV/PDF exports, #33 CMS draft/approval/publish & XSS sanitization, #34 Training registration, capacity/waitlist, attendance & participation certificates |
| `Tests\Feature\PublicSite\PublicWebsiteSmokeTest` | #35 Public pages render 200 OK, official ABSID vision/mission/7 objectives preserved, unconfirmed data hidden, sitemap/robots, SEO headers | #36 Production config/smoke verification |
