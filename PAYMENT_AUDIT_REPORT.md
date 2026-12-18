# Payment & Financial Integrity Audit Report — `absid-membership-portal`

**Audit Date:** 2026-12-18  
**Currency & Storage:** Nigerian Naira (`NGN`), stored in integer minor units (**kobo**).  
**Environment:** Sandbox / `Http::fake()` only — zero real financial transactions initiated.

---

## 1. Audited Fee Schedule Compliance

| Category | Code | Application Fee (Non-Refundable) | Registration Fee (Post-Approval Only) | Total Initial | Verified |
|---|---|---|---|---|---|
| Professional Member | `PRO` | ₦2,000 (`200000` kobo) | ₦10,000 (`1000000` kobo) | ₦12,000 | PASS |
| Associate Member | `ASS` | ₦3,000 (`300000` kobo) | ₦10,000 (`1000000` kobo) | ₦13,000 | PASS |
| Honorary Member | `HON` | ₦5,000 (`500000` kobo) | ₦10,000 (`1000000` kobo) | ₦15,000 | PASS |

- No automatic annual dues, renewal charges, penalties, or unapproved levies exist anywhere in the codebase.

## 2. Financial Controls Verified & Defects Closed

1. **Post-Approval Registration Fee Gate:** `InvoiceService::createRegistrationFeeInvoice()` and `PaymentService::assertInvoicePayable()` strictly refuse registration fee creation/payment for any unapproved application (and require General Body conferral for Honorary).
2. **Server-Side Amount & Currency Validation:** `PaymentService::verifyFromGatewayPayload()` validates exact kobo match (`gatewayAmountKobo === invoice.amount_kobo`) and currency match (`NGN`), rejecting mismatches and logging `payment.amount_mismatch` to `audit_logs`.
3. **Paystack & Flutterwave Gateways (`DEF-02` Closed):**
   - Paystack: Checkout initialization, server callback verification (`/transaction/verify/{ref}`), and HMAC-SHA512 webhook (`X-Paystack-Signature`).
   - Flutterwave: Completed checkout initialization (`POST /v3/payments`), server callback verification (`/v3/transactions/{id}/verify`), and `verif-hash` signed webhook.
4. **Idempotency & Replay Safety:** Replaying the same signed webhook returns `{"status":"duplicate_ignored"}` and never produces duplicate payments, receipts, members, registration numbers, or certificates.
5. **Immutable Verified Ledger & Adjustments (`DEF-03` Closed):** Modifying or deleting a verified `Payment` throws `LogicException`. Finance Officers record corrections/reversals/waivers via `financial_adjustments` directly from the upgraded Finance Admin UI (which now includes full multi-criteria filters and inline manual bank transfer rejection).
6. **Card Data Isolation:** Zero card numbers, CVVs, or PINs are accepted, stored, or logged by ABSID servers.

## 3. External Credentials Required Before Live Collections
- Live Paystack / Flutterwave keys (`PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY`, `PAYSTACK_WEBHOOK_SECRET`, `PAYMENT_SANDBOX_MODE=false`) in production `.env`.
- Official Association bank account details in **Admin → System Settings** (hidden until populated).
