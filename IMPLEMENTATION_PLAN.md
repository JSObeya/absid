# Implementation Plan — `absid-membership-portal`

## Phased Delivery Roadmap

| Phase | Scope | Key Deliverables |
|---|---|---|
| **Phase 1** | Planning & Architecture | Environment audit (Laragon + Hostinger), `PROJECT_REQUIREMENTS.md`, `ARCHITECTURE.md`, `DATABASE_SCHEMA.md`, `ERD.md`, `MEMBERSHIP_WORKFLOW.md`, `ROLE_PERMISSION_MATRIX.md`, `IMPLEMENTATION_PLAN.md` |
| **Phase 2** | Application Foundation | Laravel 13.x init, MySQL DB `absid_portal`, Spatie Permissions, Livewire, DomPDF, QR code lib, Auth + Email Verification + TOTP 2FA, base migrations & seeders, ABSID design system & layouts |
| **Phase 3** | Public Website & CMS | Homepage, About, Membership, Directory, Verify, Training, Resources, News, Gallery, Partners, Welfare Info, Contact, Legal/Accessibility, Sitemap/Robots, Admin CMS |
| **Phase 4** | Online Membership Application | Multi-step Livewire application wizard, category selection, application fee invoice generation, controlled official form issuance, private document uploads, draft saving & tracking |
| **Phase 5** | Executive Review & Approval | Preliminary screening, correction requests, individual executive endorsements (2-distinct enforcement), material change invalidation, council decision recording, Honorary nomination & General Body conferral |
| **Phase 6** | Payments & Registration | Paystack & Flutterwave sandbox/configurable gateways, signed webhooks, idempotent verification, bank transfer manual verification, post-approval registration invoice, atomic registration number generation & financial reports/exports |
| **Phase 7** | Documentation & Member Dashboard | A4 Landscape PDF Certificate, ID-1 Digital Card, QR public verification portal (rate-limited), consent-based Professional Member Directory, complete responsive Member Dashboard (light/dark) |
| **Phase 8** | Association Operations | Training & Events (registration, capacity, waitlists, attendance, participation certificates), 12-category Knowledge Centre, Partnerships SRM, confidential Welfare module (separated approval/disbursement), Communications, Executive Analytics Dashboard |
| **Phase 9** | Security & Quality Assurance | Comprehensive PHPUnit/Pest suite covering all 36 acceptance criteria, security & RBAC audits, concurrent registration test, private file protection test, live browser verification across viewports |
| **Phase 10** | Deployment Preparation | Production Vite build, `.env.example`, `HOSTINGER_DEPLOYMENT.md`, `BACKUP_AND_RESTORE.md`, user/admin guides, `TEST_PLAN.md`, `TEST_RESULTS.md`, `SECURITY_GUIDE.md`, `PAYMENT_INTEGRATION.md`, `CHANGELOG.md`, `KNOWN_ISSUES.md`, `README.md` |

## Acceptance Criteria Checklist (36 Automated & Verified Checks)

1. Applicant account creation
2. Email verification
3. Authentication & password reset (+ 2FA for privileged users)
4. Correct application fees (`PRO` ₦2,000, `ASS` ₦3,000, `HON` ₦5,000)
5. Prevention of official form issuance before application fee verification
6. Application draft saving & resuming
7. Secure private supporting document uploads (MIME/size/extension validation)
8. Application submission & unique reference generation
9. Executive role + active appointment authorization
10. Prevention of duplicate executive endorsements (DB + service)
11. Prevention of approval before 2 distinct valid endorsements
12. Prevention of automatic council approval from endorsements alone
13. Endorsement invalidation after material application edits
14. Correction request and resubmission workflow
15. Executive council decision recording
16. Honorary Membership General Body conferral requirement
17. Prevention of registration fee initiation before approval
18. Server-side payment amount & currency validation (kobo / NGN)
19. Paystack / Flutterwave webhook signature verification
20. Idempotent duplicate callback & webhook prevention
21. Transaction-safe unique registration number generation
22. Membership certificate PDF generation (gated on approved template/signatories)
23. Digital ID-1 identification card generation
24. Public QR & registration number verification (zero PII leakage + rate limiting)
25. Certificate revocation & versioned reissuance
26. Private document access authorization (IDOR protection)
27. Public member directory consent & admin approval gate
28. Prevention of unauthorized administrative access
29. Prevention of unauthorized financial edits (adjustment-only integrity)
30. Welfare confidentiality & separation of approval vs disbursement
31. Database-driven dashboard statistics accuracy (no fabricated metrics)
32. Report generation & CSV/PDF exports
33. CMS draft/approval/publish & XSS sanitization
34. Training registration, capacity/waitlist, attendance & participation certificates
35. Responsive UI & WCAG 2.2 AA accessibility across desktop/tablet/mobile
36. Production deployment compatibility & smoke verification
