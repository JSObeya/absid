# ABSID Audit 03A — Remaining External & Governance Requirements

**Release:** `v1.2.0`  
**Date:** 2026-12-20  

All actionable software security and functional integrity defects identified in Audit 03A have been resolved and verified in code. The items below remain external operational, hosting, or ABSID management prerequisites and cannot be hardcoded by engineering.

---

## 1. Hostinger Production Deployment (Awaiting Explicit Owner Authorization)
- Audit 03A changes are committed locally only (`v1.2.0`). Per project governance, **no push to GitHub or deployment to `https://absid.org` has been performed yet**.
- Once authorized, run `scripts/push-and-deploy.ps1` (which pushes `main`, pulls onto Hostinger, syncs `public/build` to `public_html/build`, runs `composer install --no-dev --optimize-autoloader --no-scripts`, `package:discover`, `migrate --force`, and refreshes Laravel caches).
- Verify Hostinger cron jobs are active for:
  - `* * * * * php /home/u986744484/domains/absid.org/app/artisan schedule:run >> /dev/null 2>&1` (which drives queued `PortalEventNotification` processing under `QUEUE_CONNECTION=database`).

## 2. Payment Gateway Live Configuration
- **Paystack (Primary):** Set `PAYMENT_SANDBOX_MODE=false`, `PAYSTACK_ENABLED=true`, and configure live `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY`, `PAYSTACK_WEBHOOK_SECRET` in Hostinger `.env`. Register webhook URL `https://absid.org/webhooks/paystack`.
- **Flutterwave (Optional):** Keep `FLUTTERWAVE_ENABLED=false` until ABSID opens a merchant account and supplies live `FLUTTERWAVE_PUBLIC_KEY`, `FLUTTERWAVE_SECRET_KEY`, and `FLUTTERWAVE_WEBHOOK_HASH` (`https://absid.org/webhooks/flutterwave`).
- **Bank Transfer Details:** Populate official ABSID bank name, account name, account number, and transfer instructions in `/admin/settings`.

## 3. ABSID Management & Governance Approvals
1. **Official Document Templates & Signatories:** Approve the Certificate, Individual ID Card, and Business Entity ID Card templates in `/admin/certificates`, upload private signature/seal assets for authorized ABSID signatories, and decide whether to enable `require_signatory_asset` in `/admin/settings`.
2. **Official Branding & Contact Details:** Upload the official ABSID logo and populate/approve office address, phone, email, and hours in `/admin/settings`.
3. **Executive Council Roster & Electronic Endorsement Policy:** Assign real Executive Council accounts in `/admin/users` with active `ExecutiveAppointment` records, and confirm whether electronic endorsement acknowledgements (`electronic_endorsement_approved`) are authorized alongside uploaded signed forms.
4. **Two-Factor Authentication Enforcement Policy:** Currently `REQUIRE_ADMIN_2FA=false` on Hostinger per owner instruction ("passwords alone should be okay until I choose otherwise"). When ready for production governance hardening, flip `REQUIRE_ADMIN_2FA=true` in Hostinger `.env` so privileged accounts must enroll the newly hardened TOTP 2FA.
5. **Welfare Policy Approval:** Keep `welfare_enabled=false` until ABSID formally adopts written welfare eligibility and disbursement rules.
6. **Legal & NDPA 2023 Review:** Have legal counsel review the published Privacy Policy, Terms of Use, Code of Conduct, and NDPA data retention/export procedures before public launch.
7. **Interactive Browser UAT:** Perform a live desktop/tablet/mobile browser walkthrough (including 2FA enrollment/replacement, PDF certificate/ID preview, technical resource download, CMS management, and filtered CSV exports) after deploying `v1.2.0` to staging or production.

## 4. Known Technical Notes (Non-Blocking)
- **CSP `'unsafe-inline'`/`'unsafe-eval'`:** Retained in `SecurityHeaders.php` to support Alpine.js/Livewire dynamic expressions; migrating to strict nonce-based CSP is a future hardening enhancement.
- **Vite JS Bundle Size:** `app-*.js` is 607 kB raw (172 kB gzipped) due to Chart.js being bundled into the shared entry point; code-splitting Chart.js to admin dashboard routes only is a low-priority performance optimization.
