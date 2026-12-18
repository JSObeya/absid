# ABSID Association Website & Membership Management System — Project Requirements

## 1. Organization Overview

**Organization Name:** Association of Benue Solar Installers and Dealers (ABSID)  
**Nature:** Professional, non-profit, and non-partisan association  
**Project Name:** `absid-membership-portal`  
**Production Domain:** `https://absid.org` (Hosted on Hostinger)

### Authoritative Vision
> To be a credible, professional, and technically competent body, promoting sustainable renewable-energy access, professional standards, economic development, and environmental sustainability.

### Authoritative Mission
> Uniting solar-energy professionals, practitioners, and businesses for capacity building, technical standards advancement, and professional development for responsible industry growth.

### Authoritative Objectives
1. To promote professionalism, competence, and ethical conduct among members without bias to tribal or religious affiliations.
2. To encourage compliance with applicable technical, safety, environmental, and quality assurance standards.
3. To facilitate professional development, mentorship, training, conferences, workshops, and knowledge exchange.
4. To promote collaboration between industry, regulators, professional bodies, financial institutions, Government, and academia.
5. To provide financial assistance, social welfare support, and relief to members.
6. To organise routine installer training and refresher courses to minimize hazards and promote professionalism.
7. Foster better relationships among all players in the Solar industry and the general public.

> **Content Integrity Policy:** No unconfirmed association history, executive names, government recognition, accreditation, partnerships, physical addresses, telephone numbers, registration statistics, testimonials, or achievements are fabricated. All unconfirmed metadata is configurable in System Settings and hidden from public display until populated and approved.

---

## 2. Membership Categories & Official Fee Schedule (NGN)

All monetary amounts are stored in integer minor units (**kobo**, 1 NGN = 100 kobo).

| Category | Code | Eligibility Summary | Application Fee (Non-refundable) | One-Time Registration Fee (Post-Approval Only) | Total Initial Fees |
|---|---|---|---|---|---|
| **Professional Member** | `PRO` | Solar Engineers, Dealers, Installers, Technicians, Consultants actively engaged with recognized competence | ₦2,000 (`200000` kobo) | ₦10,000 (`1000000` kobo) | ₦12,000 |
| **Associate Member** | `ASS` | Individuals, institutions, students, researchers, investors, manufacturers, suppliers relevant to the sector | ₦3,000 (`300000` kobo) | ₦10,000 (`1000000` kobo) | ₦13,000 |
| **Honorary Member** | `HON` | Distinguished individuals who rendered exceptional service to the solar sector or ABSID, conferred by the General Body | ₦5,000 (`500000` kobo) | ₦10,000 (`1000000` kobo) | ₦15,000 |

### Fee Governance Rules
- Application fees are **non-refundable** and must be verified before the official application form is issued.
- Registration fees are **one-time** and **cannot** be initiated or paid prior to formal approval (and General Body conferral for Honorary Members).
- **No automatic annual dues, renewal fees, penalties, or levies** are charged.
- Future fee changes require restricted administrative authorization, effective dates, and audit records while preserving historical fee schedules on past invoices.

---

## 3. Missing Governance Decisions & Association Approvals Required Before Launch

The system enforces safe defaults and hides unapproved content until the Association formally supplies and approves the following items:

| # | Governance / Operational Item | System Handling Until Approved |
|---|---|---|
| 1 | Official Association Logo, Brand Colors, Physical Address, Contact Phone & Email | Provisional renewable-energy palette (`#14532D`, `#16A34A`, `#FACC15`, `#0F172A`, `#F8FAFC`); contact details hidden until set in Settings |
| 2 | Official Executive Council Roster & Constitutional Office Titles | Proposed system roles (`President/Executive Chair`, `General Secretary`, etc.) configurable; no fabricated executives seeded |
| 3 | Certificate & ID Card Approved Templates, Seal, and Authorized Signatories | Stored as **draft** templates; production certificate/ID issuance is gated until template and signatories are marked approved |
| 4 | Electronic Signature Policy vs. Handwritten Endorsement Uploads | Both uploaded signed documents and electronic acknowledgements supported; policy toggle requires association approval before e-signature replaces handwritten endorsement |
| 5 | Official Registration Number Format (`ABSID/{CODE}/{YYYY}/{SEQ}`) | Configurable in System Settings with default proposed format |
| 6 | Live Payment Gateway Credentials (Paystack / Flutterwave) & Official Association Bank Account | Sandbox/mockable gateway integration; bank transfer instructions blank/hidden until configured in Settings |
| 7 | Welfare Eligibility Policy, Benefit Caps, and Disbursement Authority | Welfare module gated behind `welfare_enabled` policy flag; no fabricated benefit amounts |
| 8 | Privacy Policy, Terms of Use, Code of Conduct & NDPA 2023 Legal Review | Clearly marked as draft/pending legal and association review before production launch |
| 9 | Official Constitution PDF & Governance Documents | Uploadable via CMS/Document Manager; hidden until published |
| 10 | Mandatory Supporting Documentary Requirements per Category | Configurable per category (e.g., CAC certificate, training certificates, ID proof); never requests NIN/BVN/religion/ethnicity |

---

## 4. Requirements Traceability Matrix

| Requirement / Objective | Module(s) | Implementation Components | Verification / Tests |
|---|---|---|---|
| Objective 1: Professionalism, competence & ethical conduct (non-discriminatory) | Membership Application, Directory, Code of Conduct | Application declarations, non-discriminatory forms (no tribe/religion fields), Code of Conduct page | Form validation & privacy tests |
| Objective 2: Technical, safety, environmental & QA standards | Technical Resources, Knowledge Centre | Structured 12-category library, technical review approval workflow | Resource publishing & access tests |
| Objective 3: Training, mentorship, conferences, workshops | Training & Events | `TrainingProgramme`, `Event`, `EventRegistration`, `AttendanceRecord`, `TrainingCertificate`, `MentorshipProgramme` | Training registration, capacity, attendance & certificate tests |
| Objective 4: Industry, regulator, financial, Gov & academia collaboration | Partnerships & Stakeholders | `Partner`, `PartnershipActivity`, approval gate before public display | Partner approval & public visibility tests |
| Objective 5: Financial assistance, social welfare & relief | Welfare & Support | `WelfareCase`, `WelfareReview`, `WelfareDisbursement`, separation of approval vs disbursement | Confidentiality, RBAC & separation-of-duties tests |
| Objective 6: Routine installer training & refresher courses | Training & Events | Installer training / refresher programme types, waiting lists, attendance | Event registration & attendance tests |
| Objective 7: Solar industry & public relations | Public Website, News & Media, Member Directory, Verification | CMS, News/Announcements, consent-based Directory, Public Verification Portal | Public website, directory consent & verification tests |
| Controlled Form Issuance | Application Workflow & Finance | `ApplicationService::issueOfficialForm()` gated on verified application fee payment | `ApplicationWorkflowTest` |
| Two Distinct Executive Endorsements | Executive Endorsement | DB unique constraint `(application_id, executive_user_id, application_revision)` + `EndorsementService` | `EndorsementWorkflowTest` |
| Separate Council Approval & Honorary Conferral | Council Decision & Honorary Workflow | `CouncilDecision`, `HonoraryConferral`, state machine enforcement | `ApprovalAndConferralTest` |
| Post-Approval Registration Fee & Payment Integrity | Finance & Payments | Kobo storage, Paystack/Flutterwave webhook HMAC validation, idempotency, manual review | `PaymentIntegrityTest` |
| Transaction-Safe Registration Number | Registration Completion | `registration_sequences` with `lockForUpdate()`, unique index | `RegistrationCompletionTest` |
| Certificates, ID Cards & Public QR Verification | Certificates & Verification | DomPDF A4 Landscape Certificate, ID-1 Card, cryptographic verification tokens, rate limiting | `CertificateAndVerificationTest` |
| Security, RBAC, 2FA, Private Files & Audit Logs | Security & Governance | Spatie Permissions, Laravel Policies, TOTP 2FA, private storage disk controller, immutable `audit_logs` | `SecurityAndRbacTest` |
