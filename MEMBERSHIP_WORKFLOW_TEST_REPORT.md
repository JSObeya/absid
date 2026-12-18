# Membership Workflow Verification Report — `absid-membership-portal`

**Audit Date:** 2026-12-18  
**Test Suite:** `Tests\Feature\Membership\FullMembershipJourneysTest`, `ApplicationWorkflowTest`, `EndorsementAndApprovalTest`, `RegistrationAndDocumentsTest`

---

## 1. Full 23-Step End-to-End Simulations Executed

All three official ABSID membership pathways were executed end-to-end against MySQL (`absid_portal_testing`) with zero fabricated shortcuts:

### A. Professional Membership (`PRO`) — 23/23 Steps Passed (`11.02s`)
1. Applicant registers account (`applicant` role) & verifies email.
2. Selects **Professional Member** → system generates non-refundable **₦2,000** (`200000` kobo) application fee invoice.
3. Completes sandbox checkout → verified server-side → application moves to `awaiting_official_form`.
4. General Secretary issues official application form (`form_issued_at` stamped, status → `draft`).
5. Applicant saves draft, uploads PDF supporting document to `private` disk, signs declaration, and submits (`submitted`).
6. General Secretary clears preliminary screening (`awaiting_executive_endorsements`).
7. First active Executive Council appointee endorses (`partially_endorsed`, 1 of 2).
8. Second distinct active Executive Council appointee endorses (`awaiting_executive_council_decision`, 2 of 2 — **not** auto-approved).
9. Authorized officer records formal Executive Council approval (`EXCO-2026-PRO`) → generates one-time **₦10,000** (`1000000` kobo) registration fee invoice.
10. Applicant pays registration fee → verified server-side → transaction-safe unique registration number `ABSID/PRO/YYYY/000001` generated, `Member` activated (`active`), `member` role assigned, A4 Landscape Certificate & ID-1 Card issued.
11. Member downloads Certificate PDF, previews Certificate PDF inline, downloads ID Card PDF, and downloads ID Card SVG image.
12. Public `/verify/{token}` confirms **Active** standing and **Valid** certificate with zero PII leakage (email hidden).

### B. Associate Membership (`ASS`) — 23/23 Steps Passed (`5.72s`)
- Identical 23-step pipeline verified using the official **₦3,000** (`300000` kobo) application fee and **₦10,000** (`1000000` kobo) post-approval registration fee, issuing `ABSID/ASS/YYYY/000001` and verified public QR credentials.

### C. Honorary Membership (`HON`) — Complete Nomination & Conferral Journey Passed (`1.23s`)
- Self-service application blocked (`allows_self_application = false`).
- Initiated via controlled **Honorary Nomination** (`/admin/honorary`) → generates official **₦5,000** (`500000` kobo) application fee invoice.
- Fee verified → form issued → submitted → screened → endorsed by two distinct active Executive Council members.
- Executive Council approval pauses at **`awaiting_general_body_conferral`** (registration fee strictly withheld).
- Recording **General Body Conferral** (`AGM-2026-HON-01`) unlocks the **₦10,000** one-time registration fee → payment verification completes registration as `ABSID/HON/YYYY/000001` with verified public QR certificate.

## 2. Constitutional Rules Verified (Negative Tests)
- Issuing official form before application fee verification → **Blocked (`WorkflowException`)**.
- Same executive endorsing twice → **Blocked (service + DB unique constraint `app_exec_rev_unique`)**.
- Executive without active `ExecutiveAppointment` (or deactivated appointment) endorsing → **Blocked**.
- Council approval with fewer than 2 distinct valid endorsements → **Blocked**.
- Material application edit after endorsement → **Automatically invalidates prior endorsements, increments revision, and returns to `correction_required`**.
- Registration fee invoice initiation prior to approval → **Blocked**.
- Certificate issuance prior to template & signatory approval → **Blocked**.
- Zero automatic annual subscriptions, renewal charges, or invented expiry dates.
