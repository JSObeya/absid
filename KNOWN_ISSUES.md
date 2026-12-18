# Known Issues, Assumptions & Pending Association Decisions

**Last Updated:** 2026-12-18 (Post-Implementation Audit 02)

## 1. Pending Association Governance Approvals (Required Before Public Launch)

1. **Official Branding & Contact Information:** Official ABSID logo (now uploadable in **Admin → System Settings**), physical office address, telephone numbers, and official email (`info@absid.org`) must be supplied and approved. Unapproved contact fields remain hidden on the public website.
2. **Certificate & ID Card Templates and Authorized Signatories:** Production issuance is intentionally locked until ABSID leadership approves the templates and uploads official private signatory assets under **Admin → Certificates & Signatories**.
3. **Electronic Signature Policy:** Both uploaded signed endorsement documents and electronic endorsement acknowledgements are supported; leadership should confirm whether electronic acknowledgements alone satisfy constitutional signing rules.
4. **Live Payment Gateways & Association Bank Account:** Paystack and Flutterwave run in sandbox mode (`PAYMENT_SANDBOX_MODE=true`) until live API keys are supplied in production `.env`. Association bank details remain hidden until entered in System Settings.
5. **Welfare Policy Activation:** Online welfare requests are gated behind `welfare_enabled = false` until formal eligibility rules and benefit limits are ratified.
6. **Legal Review (NDPA 2023):** Draft Privacy Policy, Terms of Use, and Code of Conduct must be reviewed and adopted by ABSID legal counsel before public launch.
7. **Production Bootstrap:** Super Administrator must be created interactively on Hostinger via `php artisan absid:create-super-admin` (zero hardcoded passwords), followed by immediate 2FA enrollment and Hostinger Cron setup for `schedule:run`.

## 2. Environment & Operational Notes

- **Hostinger Disabled PHP Functions (`proc_open`, `symlink`, `exec`):** Fully mitigated in `scripts/deploy.sh` (`composer install --no-scripts` + `php artisan package:discover` and SSH `ln -sfn` for storage symlinks).
- **No Node.js on Hostinger:** Compiled Vite production assets (`public/build`) are built locally (`npm run build`) and synced cleanly via `scripts/push-and-deploy.ps1` and `scripts/deploy.sh`.
- **Automated Chrome Screenshot Capture:** Host Chrome remote debugging (`DevToolsActivePort`) was inactive during Audit 02; enable `chrome://inspect/#remote-debugging` if automated browser screenshots are desired alongside manual UAT.
- **SMS / WhatsApp & Malware Scanning:** SMS/WhatsApp channels are disabled until credentials & opt-in consent are supplied; ClamAV malware scanning requires VPS infrastructure (strict MIME, magic-byte `finfo`, extension allowlist, double-extension rejection, size limits, and private non-executable storage isolation are enforced on shared hosting).
