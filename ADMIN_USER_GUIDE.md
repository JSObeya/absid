# Administrator User Guide — `absid-membership-portal`

## 1. Initial Production Bootstrap (Super Administrator)

Never use default passwords. Create the first Super Administrator via SSH/CLI:
```bash
php artisan absid:create-super-admin
```
Log in at `/login`, then enroll **Two-Factor Authentication (2FA)** immediately under **Account Settings → Security**.

---

## 2. System Configuration Before Public Launch

Navigate to **Admin → System Settings** to configure:
- **Organization & Branding:** Official association logo, primary/secondary/accent colors (defaults to `#14532D`, `#16A34A`, `#FACC15`), physical office address, official phone, official contact email (`info@absid.org`). Unpopulated contact fields remain hidden on the public website.
- **Membership & Governance:** Registration number pattern (`ABSID/{CODE}/{YYYY}/{SEQ}`), electronic endorsement policy toggle, and `welfare_enabled` policy toggle.
- **Payment Settings:** Active gateway (`paystack` or `flutterwave`), sandbox mode toggle, and official bank transfer details (hidden until populated).

---

## 3. Managing Membership Applications & Governance

1. **Application Fee Verification:**
   - Online payments via Paystack/Flutterwave verify automatically via server-side callbacks/webhooks.
   - Manual bank transfers appear under **Admin → Payments → Pending Verification**. Inspect uploaded proof and approve or reject.
2. **Official Application Form Issuance (General Secretary / Membership Officer):**
   - Once the application fee is verified (`application_fee_paid` / `awaiting_official_form`), open the application under **Admin → Applications** and click **Issue Official Application Form**.
3. **Preliminary Screening:**
   - Review submitted applicant details and private supporting documents.
   - Either **Request Corrections** (with clear applicant-facing notes) or **Clear for Executive Endorsement**.
4. **Executive Council Endorsements (Active Executive Council Appointees Only):**
   - Manage active appointments under **Admin → Executive Appointments**.
   - Two **distinct** eligible executives must independently review and endorse the current application revision (electronic acknowledgement or uploaded signed endorsement document).
   - If the applicant edits submitted information after endorsement, existing endorsements are automatically invalidated and fresh review is required.
5. **Executive Council Decision:**
   - Once **Fully Endorsed** (2 distinct valid endorsements), an authorized officer records the formal Council Decision (**Approved**, **Rejected**, or **Return for Correction**) with meeting reference and date.
6. **Honorary Membership Nomination & Conferral:**
   - Initiate nominations under **Admin → Honorary Nominations** (never via public self-registration).
   - After endorsements and Council recommendation, record the **General Body Conferral Decision** (meeting/resolution reference and date) before registration fee invoicing.
7. **Registration Completion:**
   - Approved applicants receive a one-time **₦10,000 Registration Fee Invoice**.
   - Once verified, the system atomically generates the unique registration number (`ABSID/{CODE}/{YYYY}/{SEQ}`) and activates the member account.

---

## 4. Certificates, ID Cards & Authorized Signatories

1. Go to **Admin → Certificates & Templates**.
2. Upload approved authorized signatory signature images (stored privately) and mark signatories as **Approved**.
3. Review the A4 Landscape Certificate and ID-1 Card templates and mark them **Approved**.
4. Once approved, certificates and ID cards can be issued, reissued (versioned), or revoked with audit reasons.

---

## 5. Operations Modules

- **Directory Moderation:** Approve or reject member directory listings under **Admin → Member Directory**.
- **Training & Events:** Create programmes, manage registrations/waitlists, mark attendance, export CSV rosters, and issue participation certificates.
- **Technical Resources:** Publish articles/PDFs/links; safety-critical resources require explicit technical review approval.
- **Partnerships:** Manage stakeholder records and approve which partnerships appear publicly.
- **Welfare Management:** Confidential module. Welfare Officer reviews/approves cases; Finance Officer separately authorizes disbursement.
- **CMS & News:** Create drafts, schedule, approve, and publish website pages, news/announcements, FAQs, and media gallery items.
- **Reports & Audit Logs:** Filter analytics by date range and category, export CSV/PDF reports, and inspect immutable audit logs.


## 03B local development • 2026-12-21

Start at CMS, News & Enquiries → Content overview. See CMS_USER_GUIDE.md and TECHNICAL_REVIEW_WORKFLOW.md for release controls and CMS_03B_REMAINING_REQUIREMENTS.md for limitations.
