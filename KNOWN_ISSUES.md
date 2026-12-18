# Known Issues, Assumptions & Pending Association Decisions

## 1. Pending Association Governance Approvals (Required Before Production Launch)

1. **Official Branding & Contact Information:** Official ABSID logo, physical office address, phone numbers, and official email (`info@absid.org`) must be configured in **Admin → System Settings** before launch. Until supplied, unconfirmed contact blocks are hidden publicly.
2. **Certificate & ID Card Templates and Signatories:** Draft templates are seeded. Production certificate and ID card issuance is intentionally locked until an authorized administrator uploads approved signatory assets and marks both the template and signatories as **Approved**.
3. **Electronic Signature Policy:** Both uploaded signed endorsement documents and electronic endorsement acknowledgements are supported. Association leadership should confirm whether electronic acknowledgements alone satisfy constitutional signing requirements.
4. **Live Payment Gateways & Bank Account Details:** Paystack/Flutterwave operate in sandbox/test mode until live API keys are supplied in `.env`. Association bank transfer details remain hidden until entered in System Settings.
5. **Welfare Policy Activation:** Welfare case submissions are disabled by default (`welfare_enabled = false`) until ABSID approves formal eligibility criteria, benefit limits, and disbursement governance.
6. **Legal Review (NDPA 2023):** Draft Privacy Policy, Terms of Use, Code of Conduct, and data retention periods must be reviewed by ABSID legal counsel before production use.

## 2. Hostinger Environment Notes

- **PHP `symlink()`, `exec()`, `proc_open()` disabled:** All application logic avoids shell execution. Use SSH `ln -s` for public storage linking (documented in `HOSTINGER_DEPLOYMENT.md`).
- **No Node.js on Hostinger:** Run `npm run build` locally and deploy the compiled `public/build` artifacts.
- **No Persistent Queue Daemon:** Uses database queues processed via Hostinger Cron (`schedule:run` running short-lived `queue:work --stop-when-empty`).
- **Local PHP vs Hostinger PHP:** Local Laragon defaults to PHP 8.5.6 while Hostinger defaults to PHP 8.3.38; `composer.json` locks `config.platform.php = 8.3.38` to prevent PHP 8.4/8.5-only package resolution issues.

## 3. Known Technical Limitations

- **SMS & WhatsApp Notifications:** Disabled by default until approved provider credentials and member opt-in consent policies are configured.
- **Malware Scanning on Uploads:** Shared hosting does not include ClamAV (`clamdscan`). Strict MIME inspection, magic-byte validation (`fileinfo`), extension allowlists, size limits, and private non-executable storage isolation are enforced instead.
