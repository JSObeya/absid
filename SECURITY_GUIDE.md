# Security & Privacy Guide — `absid-membership-portal`

## 1. Security Architecture Summary

| Control | Implementation |
|---|---|
| **Authentication** | Laravel session-based authentication, Argon2id/Bcrypt password hashing, email verification, password reset throttling, login rate limiting (5 attempts / minute) |
| **Two-Factor Authentication (TOTP)** | RFC 6238 TOTP (Google Authenticator / Authy compatible) with encrypted `two_factor_secret` and single-use encrypted recovery codes. Mandatory enforcement option for privileged (`admin.access`) accounts |
| **Authorization (RBAC + Policies)** | `spatie/laravel-permission` + strict Laravel Policies + `ExecutiveAppointment` validation for endorsements. Never relies on UI hiding alone |
| **CSRF & XSS Prevention** | Laravel CSRF tokens on all POST/PUT/PATCH/DELETE forms; Blade auto-escaping `{{ }}`; `HtmlSanitizerService` allowlist sanitization for CMS rich text |
| **SQL Injection Prevention** | Eloquent ORM & parameterized PDO bindings throughout; zero raw unparameterized user input |
| **Private File Isolation** | Supporting applicant documents, payment proof uploads, welfare documents, and authorized signatory images are stored on the private disk (`storage/app/private`), outside `public/` and `public_html/`. Served exclusively via `SecureFileController` with strict policy checks, MIME validation, extension allowlist, and size limits |
| **HTTP Security Headers** | `SecurityHeaders` middleware injects `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Content-Security-Policy`, and `Strict-Transport-Security` over HTTPS |
| **Rate Limiting** | Dedicated limiters for login, registration, public verification (`/verify`), contact/directory enquiries, and webhooks |
| **Financial Integrity** | Amounts stored in integer kobo; HMAC-SHA512 webhook signature verification; server-side gateway verification; idempotent event tracking; adjustment-only corrections (verified payments cannot be mutated) |
| **Immutable Audit Logs** | `audit_logs` table is append-only. Policies deny update/delete. Never logs passwords, secret keys, payment card numbers, or private document contents |
| **Admin Bootstrap** | Zero hardcoded default admin passwords. Initial Super Administrator is created interactively via `php artisan absid:create-super-admin` |

---

## 2. Nigeria Data Protection Act (NDPA) 2023 Readiness Support

> **Legal Notice:** Implementing technical privacy controls supports compliance readiness but does **not** constitute legal certification. ABSID must have its Privacy Policy, Terms of Use, Data Processing Agreements, and retention schedules reviewed and approved by qualified legal counsel before production launch.

### Built-In Technical Controls
- **Data Minimization:** Application forms collect only information necessary for membership evaluation. The system does **not** request NIN, BVN, bank account details, tribal affiliation, or religious affiliation.
- **Separate Public Directory Consent:** Registered members are **not** listed publicly by default. Listing requires explicit opt-in consent (`directory_listings.consent_given = true`), administrative approval, and can be withdrawn at any time from the Member Dashboard.
- **Public Verification Minimization:** `/verify` exposes only approved public fields (display name, membership category, registration number, membership status, certificate validity, and issuance date). It never exposes email, phone, address, payments, or private documents.
- **Data Subject Rights Support:**
  - Members can update permitted account/profile details.
  - Data access export and account anonymization/deletion requests are handled via controlled administrative workflows with audit logging, preserving statutory financial and governance integrity.
- **Search Engine Exclusion:** Authenticated routes (`/dashboard`, `/admin`, `/member`, `/files/private/*`) set `X-Robots-Tag: noindex, nofollow` and are excluded in `robots.txt` (in addition to server-side access controls).

---

## 3. Incident & Personal Data Breach Response Checklist

1. **Contain:** Revoke compromised sessions (`DELETE FROM sessions` or rotate `APP_KEY` if necessary), disable compromised user accounts, rotate SMTP/gateway/DB credentials.
2. **Assess:** Inspect `audit_logs`, web server access logs, and `storage/logs/laravel.log` to determine scope and affected records.
3. **Preserve Evidence:** Archive logs and database snapshots securely before remediation.
4. **Notify:** Follow NDPA 2023 statutory notification timelines to the Nigeria Data Protection Commission (NDPC) and affected data subjects as advised by ABSID's legal counsel.
5. **Remediate & Document:** Patch root cause, verify with automated tests, and record post-incident findings.
