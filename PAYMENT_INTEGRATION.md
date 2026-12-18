# Payment Integration Guide — `absid-membership-portal`

## 1. Supported Payment Channels

1. **Paystack (Proposed Primary Online Gateway)**
   - Nigerian Naira (`NGN`) checkout via Paystack Standard Transaction API.
   - Server-side transaction initialization (`POST /transaction/initialize`) and verification (`GET /transaction/verify/{reference}`).
   - Signed webhook handling (`POST /webhooks/paystack`) verifying `X-Paystack-Signature` using `hash_hmac('sha512', $rawPayload, $secretKey)`.
2. **Flutterwave (Optional Configurable Gateway)**
   - Configurable alternative online checkout and server-side verification (`GET /v3/transactions/{id}/verify`).
   - Signed webhook handling (`POST /webhooks/flutterwave`) verifying `verif-hash` header against `FLUTTERWAVE_WEBHOOK_HASH`.
3. **Authorized Manual Bank Transfer**
   - Association bank details are configured in Admin System Settings (never hardcoded; hidden until configured).
   - Applicants upload bank transfer evidence (PDF/JPG/PNG) stored privately.
   - Finance Officer reviews evidence and verifies or rejects with mandatory audit trail.

---

## 2. Environment Configuration

Set credentials strictly in `.env` (never commit live keys to Git):

```env
PAYMENT_DEFAULT_PROVIDER=paystack
PAYMENT_SANDBOX_MODE=true

PAYSTACK_ENABLED=true
PAYSTACK_PUBLIC_KEY=pk_test_xxxxxxxxxxxxxxxxxxxx
PAYSTACK_SECRET_KEY=sk_test_xxxxxxxxxxxxxxxxxxxx
PAYSTACK_WEBHOOK_SECRET=sk_test_xxxxxxxxxxxxxxxxxxxx
PAYSTACK_BASE_URL=https://api.paystack.co

FLUTTERWAVE_ENABLED=false
FLUTTERWAVE_PUBLIC_KEY=
FLUTTERWAVE_SECRET_KEY=
FLUTTERWAVE_WEBHOOK_HASH=
FLUTTERWAVE_BASE_URL=https://api.flutterwave.com/v3
```

---

## 3. Financial Integrity & Idempotency Rules

1. **Minor Units:** Every invoice and payment stores amounts in integer **kobo** (`₦2,000 = 200000`, `₦3,000 = 300000`, `₦5,000 = 500000`, `₦10,000 = 1000000`).
2. **Never Trust Browser Callbacks:** Redirect callbacks only trigger a server-side verification call to the gateway API.
3. **Strict Verification Checks:** Before marking a payment `verified`, `PaymentService` validates:
   - Gateway status is `success` / `successful`
   - Transaction reference matches our `payments.reference`
   - Amount in kobo matches `invoice.amount_kobo` exactly
   - Currency matches `invoice.currency` (`NGN`)
4. **Idempotent Processing:**
   - Verified payments short-circuit cleanly inside a locked DB transaction (`Invoice::lockForUpdate()`, `Payment::lockForUpdate()`).
   - Duplicate webhook deliveries are recorded/deduplicated in `payment_webhook_events` and never generate duplicate receipts, membership numbers, or certificates.
5. **Immutable Verified Payments:** Verified payment records cannot be edited or deleted. Corrections or reversals must be recorded via `financial_adjustments` by an authorized Finance Officer (`finance.create_adjustment`).
6. **Zero Card Storage:** Card numbers, CVVs, PINs, and card auth tokens are handled exclusively on Paystack/Flutterwave hosted checkout pages and never touch ABSID servers.
