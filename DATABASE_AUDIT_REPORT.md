# Database Integrity Audit Report — `absid-membership-portal`

**Audit Date:** 2026-12-18  
**Engines Verified:** MySQL 8.4.3 (Local Laragon `absid_portal` & `absid_portal_testing`) and MariaDB 12.3.4 (Hostinger `u986744484_absid`)  
**Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci` (InnoDB)

---

## 1. What Was Inspected
- All 12 migrations (`php artisan migrate:status` — 12/12 Ran cleanly)
- All 36 Eloquent models and their `belongsTo`, `hasMany`, `hasOne`, `belongsToMany` relationships
- Primary keys, foreign keys, unique constraints, composite indexes, monetary column types, transactional locking, and lazy-loading enforcement (`Model::preventLazyLoading(! app()->isProduction())`)

## 2. Verified Integrity Controls

| Integrity Control | Database & Application Enforcement | Status |
|---|---|---|
| **Duplicate Endorsement Prevention** | Composite unique index `app_exec_rev_unique` on `application_endorsements (application_id, executive_user_id, application_revision)` + service guard | Verified |
| **Registration Number Uniqueness & Concurrency Safety** | `members.registration_number` unique index + `registration_sequences (category_code, year)` unique index locked with `SELECT ... FOR UPDATE` inside `DB::transaction()` | Verified |
| **Payment Reference & Webhook Deduplication** | `payments.reference` unique index, `invoices.invoice_number` unique index, `payment_receipts.receipt_number` unique index, `payment_webhook_events (provider, event_id)` unique index | Verified |
| **Monetary Precision** | All fee schedules, invoices, payments, training fees, welfare requests/approvals, and adjustments stored in integer **kobo** (`BIGINT UNSIGNED` / signed `BIGINT` for adjustments), default currency `NGN` | Verified |
| **Historical Fee Preservation** | `applications.fee_schedule_id` FK + `invoices.fee_schedule_snapshot` JSON preserve exact fee terms even when future schedules are activated | Verified |
| **Application Revision & Status Audit Trail** | `application_revisions (application_id, revision_number)` unique index + append-only `application_status_histories` and `membership_status_histories` | Verified |
| **Immutable Financial & Audit Records** | `Payment::booted()` blocks mutating amount/currency/reference/invoice/user on verified payments and blocks deletion; `AuditLog::booted()` throws `LogicException` on update/delete | Verified |
| **N+1 Query Prevention** | `Model::preventLazyLoading(! app()->isProduction())` enabled during all automated tests; zero `LazyLoadingViolationException` errors across all test runs; added `with('activities')` eager loading on `OperationsAdminController::partnersIndex()` | Verified |
| **Backup Verification** | Non-destructive local MySQL dump verified (`mysqldump --single-transaction absid_portal`, exit code 0) | Verified |

## 3. Defects Found & Remediated
- Added eager loading `Partner::with('activities')` in `OperationsAdminController::partnersIndex()` to prevent N+1 queries when displaying activity counts per partner.
- Zero orphaned records, zero invalid foreign keys, and zero destructive migrations required.
