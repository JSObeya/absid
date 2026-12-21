# Database Schema Design — `absid-membership-portal`

**Engine:** MySQL 8.4+ / MariaDB 10.6+ (InnoDB)  
**Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`  
**Timestamps:** Stored in UTC (`APP_TIMEZONE=UTC`), rendered in `Africa/Lagos` (`WAT`) in UI.  
**Currency:** Monetary values stored in `BIGINT UNSIGNED` / `BIGINT` minor units (**kobo**), currency code `CHAR(3)` defaulting to `NGN`.

---

## 1. Authentication & Governance

- **`users`**: `id`, `name`, `email` (unique), `phone`, `email_verified_at`, `password`, `two_factor_secret` (encrypted), `two_factor_recovery_codes` (encrypted), `two_factor_confirmed_at`, `is_active`, `preferred_theme`, `last_login_at`, `remember_token`, `timestamps`, `softDeletes`
- **Spatie RBAC Tables**: `roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `model_has_permissions`
- **`executive_appointments`**: `id`, `user_id` (FK `users`), `title`, `is_active`, `can_endorse` (boolean), `appointed_at`, `ended_at`, `notes`, `created_by`, `timestamps`  
  *Index:* `(user_id, is_active, can_endorse)`

## 2. Membership & Applications

- **`membership_categories`**: `id`, `name`, `slug` (unique), `code` (`PRO`, `ASS`, `HON`, unique), `description`, `eligibility_summary`, `allows_self_application` (boolean; `false` for `HON`), `requires_general_body_conferral` (boolean; `true` for `HON`), `is_active`, `sort_order`, `timestamps`
- **`membership_fee_schedules`**: `id`, `membership_category_id` (FK), `application_fee_kobo` (`BIGINT UNSIGNED`), `registration_fee_kobo` (`BIGINT UNSIGNED`), `currency` (`NGN`), `effective_from`, `effective_to` (nullable), `approved_by` (FK `users`), `approval_reference`, `is_active`, `timestamps`
- **`applications`**: `id`, `reference` (unique, e.g. `ABSID-APP-2026-000001`), `user_id` (FK `users`), `membership_category_id` (FK), `fee_schedule_id` (FK `membership_fee_schedules`), `applicant_type` (`individual`, `business`), `status` (enum string, indexed), `current_revision` (`INT UNSIGNED` default 1), `form_issued_at`, `form_issued_by` (FK `users`), `submitted_at`, `approved_at`, `rejected_at`, `completed_at`, `declaration_accepted`, `declaration_signed_name`, `declaration_signed_at`, `declaration_ip`, `is_demo` (boolean default false), `timestamps`, `softDeletes`
- **`applicant_profiles`**: `id`, `application_id` (FK unique), `full_name`, `business_name`, `contact_person`, `phone`, `email`, `state`, `lga`, `address`, `occupation`, `specialization_summary`, `qualifications`, `industry_involvement`, `technical_training`, `certifications`, `experience_years`, `experience_summary`, `practice_evidence_notes`, `cac_registration_number`, `photo_path` (private), `timestamps`
- **`application_revisions`**: `id`, `application_id` (FK), `revision_number`, `snapshot_json` (JSON), `material_change` (boolean), `change_summary`, `created_by` (FK `users`), `created_at`
- **`application_documents`**: `id`, `application_id` (FK), `document_type`, `original_filename`, `storage_disk` (`private`), `storage_path`, `mime_type`, `size_bytes`, `sha256_hash`, `uploaded_by` (FK `users`), `verified_at`, `verified_by`, `timestamps`
- **`application_endorsements`**: `id`, `application_id` (FK), `application_revision`, `executive_user_id` (FK `users`), `executive_appointment_id` (FK `executive_appointments`), `executive_role_snapshot`, `decision` (`endorsed`, `declined`), `endorsement_method` (`electronic`, `uploaded_document`), `signed_document_path` (private, nullable), `comments`, `is_valid` (boolean default true), `invalidated_at`, `invalidation_reason`, `endorsed_at`, `timestamps`  
  *Unique Constraint:* `(application_id, executive_user_id, application_revision)` — prevents duplicate endorsements by the same executive for the same revision at the database level.
- **`application_reviews`**: `id`, `application_id` (FK), `reviewer_id` (FK `users`), `review_stage` (`preliminary_screening`, `correction_request`, `council_review`), `outcome`, `internal_notes`, `applicant_feedback`, `reviewed_at`, `timestamps`
- **`council_decisions`**: `id`, `application_id` (FK), `decision` (`approved`, `rejected`, `deferred`), `meeting_reference`, `meeting_date`, `summary`, `recorded_by` (FK `users`), `decided_at`, `timestamps`
- **`honorary_nominations`**: `id`, `application_id` (FK unique), `nominated_by` (FK `users`), `nominee_name`, `nominee_email`, `citation`, `service_justification`, `nominated_at`, `timestamps`
- **`honorary_conferrals`**: `id`, `application_id` (FK unique), `decision` (`conferred`, `declined`), `general_body_meeting_reference`, `conferral_date`, `resolution_summary`, `recorded_by` (FK `users`), `timestamps`
- **`application_status_histories`**: `id`, `application_id` (FK), `from_status`, `to_status`, `changed_by` (FK `users`), `reason`, `metadata_json`, `created_at`
- **`registration_sequences`**: `id`, `category_code`, `year`, `last_number` (`INT UNSIGNED`), `timestamps`  
  *Unique Constraint:* `(category_code, year)` — locked via `SELECT ... FOR UPDATE` inside a DB transaction.
- **`members`**: `id`, `user_id` (FK unique), `application_id` (FK unique), `membership_category_id` (FK), `registration_number` (unique, e.g. `ABSID/PRO/2026/000001`), `applicant_type`, `display_name`, `status` (`active`, `suspended`, `revoked`, `archived`), `registered_at`, `status_changed_at`, `is_demo` (boolean default false), `timestamps`
- **`membership_status_histories`**: `id`, `member_id` (FK), `from_status`, `to_status`, `changed_by` (FK `users`), `reason`, `resolution_reference`, `created_at`
- **`professional_specializations`**: `id`, `name`, `slug` (unique), `category_hint`, `is_active`, `sort_order`, `timestamps`
- **`member_specializations`**: `member_id` (FK), `professional_specialization_id` (FK), composite PK
- **`directory_listings`**: `id`, `member_id` (FK unique), `consent_given` (boolean default false), `consent_given_at`, `approval_status` (`draft`, `pending_approval`, `approved`, `rejected`), `approved_by`, `approved_at`, `business_name`, `bio`, `services_offered`, `service_locations`, `state`, `lga`, `business_phone`, `business_email`, `website_url`, `avatar_path`, `is_featured` (boolean default false), `timestamps`

## 3. Finance & Payments

- **`invoices`**: `id`, `invoice_number` (unique), `user_id` (FK), `application_id` (FK nullable), `event_registration_id` (FK nullable), `invoice_type` (`application_fee`, `registration_fee`, `training_fee`), `description`, `amount_kobo`, `currency` (`NGN`), `status` (`unpaid`, `pending_verification`, `paid`, `cancelled`, `refunded`), `due_at`, `paid_at`, `fee_schedule_snapshot_json`, `timestamps`
- **`payments`**: `id`, `reference` (unique), `invoice_id` (FK), `user_id` (FK), `provider` (`paystack`, `flutterwave`, `bank_transfer`), `provider_reference` (nullable, indexed), `amount_kobo`, `currency` (`NGN`), `status` (`initiated`, `pending_review`, `verified`, `failed`, `abandoned`, `reversed`), `paid_at`, `verified_at`, `verified_by` (FK `users` nullable), `evidence_path` (private, nullable), `evidence_notes`, `gateway_response_json`, `timestamps`
- **`payment_webhook_events`**: `id`, `provider`, `event_id` (unique per provider), `event_type`, `reference`, `signature_valid` (boolean), `payload_json`, `processed_at`, `processing_status`, `created_at`
- **`payment_receipts`**: `id`, `receipt_number` (unique), `payment_id` (FK unique), `invoice_id` (FK), `issued_at`, `metadata_json`, `timestamps`
- **`financial_adjustments`**: `id`, `payment_id` (FK), `invoice_id` (FK), `adjustment_type` (`reversal`, `correction`, `waiver`), `amount_kobo` (signed `BIGINT`), `reason`, `reference`, `approved_by` (FK `users`), `created_at`

## 4. Certificates, ID Cards & Verification

- **`document_templates`**: `id`, `type` (`certificate`, `id_card`, `id_card_business`), `name`, `version`, `config_json`, `is_approved` (boolean default false), `approved_by`, `approved_at`, `is_active`, `timestamps`
- **`authorized_signatories`**: `id`, `name`, `title`, `signature_path` (private), `seal_path` (private nullable), `is_approved` (boolean default false), `is_active`, `sort_order`, `approved_by`, `approved_at`, `timestamps`
- **`membership_certificates`**: `id`, `member_id` (FK), `certificate_number` (unique), `verification_token` (unique, 64-char hex), `version` (`INT UNSIGNED`), `template_id` (FK `document_templates`), `status` (`active`, `revoked`, `superseded`), `issued_at`, `issued_by` (FK `users`), `revoked_at`, `revoked_by`, `revocation_reason`, `snapshot_json`, `timestamps`
- **`membership_id_cards`**: `id`, `member_id` (FK), `card_number` (unique), `verification_token` (unique, 64-char hex), `version`, `template_id`, `status` (`active`, `revoked`, `superseded`), `issued_at`, `issued_by`, `revoked_at`, `revocation_reason`, `snapshot_json`, `timestamps`

## 5. Training, Resources, Content, Partnerships & Welfare

- **`training_programmes`**: `id`, `title`, `slug` (unique), `type` (`installer_training`, `refresher_course`, `workshop`, `seminar`, `conference`, `mentorship`, `technical_demo`, `safety_awareness`), `summary`, `description`, `instructor_name`, `venue`, `is_online`, `starts_at`, `ends_at`, `capacity`, `is_paid`, `fee_kobo`, `status` (`draft`, `published`, `completed`, `cancelled`), `members_only`, `created_by`, `timestamps`
- **`event_registrations`**: `id`, `training_programme_id` (FK), `user_id` (FK nullable), `member_id` (FK nullable), `participant_name`, `participant_email`, `participant_phone`, `status` (`registered`, `waitlisted`, `attended`, `cancelled`), `attendance_marked_at`, `attendance_marked_by`, `certificate_number` (unique nullable), `certificate_issued_at`, `feedback_notes`, `timestamps`
- **`resource_categories`**: `id`, `name`, `slug` (unique), `description`, `sort_order`, `timestamps`
- **`technical_resources`**: `id`, `resource_category_id` (FK), `title`, `slug` (unique), `resource_type` (`article`, `pdf`, `link`, `video`), `summary`, `body`, `file_path`, `external_url`, `access_level` (`public`, `members_only`), `source_attribution`, `author_name`, `is_safety_critical` (boolean), `review_status` (`draft`, `pending_review`, `approved`, `archived`), `reviewed_by`, `reviewed_at`, `published_at`, `created_by`, `timestamps`
- **`partners`**: `id`, `name`, `slug` (unique), `category` (`government`, `regulator`, `professional_body`, `business`, `financial`, `academic`, `training`, `development`), `description`, `contact_person`, `contact_email`, `contact_phone`, `website_url`, `logo_path`, `approval_status` (`draft`, `approved`, `archived`), `is_public` (boolean default false), `approved_by`, `approved_at`, `timestamps`
- **`partnership_activities`**: `id`, `partner_id` (FK), `title`, `activity_type`, `activity_date`, `summary`, `memorandum_path` (private), `recorded_by`, `timestamps`
- **`pages`**: `id`, `title`, `slug` (unique), `excerpt`, `body`, `meta_title`, `meta_description`, `status` (`draft`, `pending_approval`, `published`), `published_at`, `scheduled_at`, `is_system_page`, `created_by`, `approved_by`, `timestamps`
- **`posts`**: `id`, `title`, `slug` (unique), `category` (`news`, `announcement`, `industry_update`, `training_notice`, `press_release`, `safety_campaign`), `excerpt`, `body`, `featured_image`, `featured_image_alt`, `is_featured`, `status` (`draft`, `pending_review`, `published`), `published_at`, `meta_title`, `meta_description`, `author_id`, `approved_by`, `timestamps`
- **`media_items`**: `id`, `title`, `caption`, `alt_text`, `file_path`, `album`, `is_illustrative` (boolean default false), `is_published`, `uploaded_by`, `timestamps`
- **`faqs`**: `id`, `category`, `question`, `answer`, `sort_order`, `is_published`, `timestamps`
- **`contact_enquiries`**: `id`, `name`, `email`, `phone`, `subject`, `message`, `target_member_id` (FK nullable for directory enquiries), `status` (`new`, `in_progress`, `resolved`), `ip_address`, `timestamps`
- **`welfare_cases`**: `id`, `reference` (unique), `member_id` (FK), `assistance_category`, `summary`, `details`, `requested_amount_kobo` (nullable), `approved_amount_kobo` (nullable), `status` (`submitted`, `under_review`, `approved`, `rejected`, `disbursed`, `closed`), `supporting_document_path` (private), `reviewed_by`, `approved_by`, `approved_at`, `disbursed_by`, `disbursed_at`, `disbursement_reference`, `internal_notes`, `timestamps`
- **`support_tickets`**: `id`, `reference` (unique), `user_id` (FK), `subject`, `message`, `status` (`open`, `in_progress`, `resolved`, `closed`), `admin_reply`, `replied_by`, `replied_at`, `timestamps`
- **`system_settings`**: `id`, `group`, `key` (unique), `value`, `type`, `is_public`, `updated_by`, `timestamps`
- **`audit_logs`**: `id`, `actor_id` (FK `users` nullable), `actor_name`, `event`, `auditable_type`, `auditable_id`, `old_values_json`, `new_values_json`, `ip_address`, `user_agent`, `created_at` (append-only, no `updated_at`)
- **Laravel Core Tables**: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `notifications`, `password_reset_tokens`


## 03B local development • 2026-12-21

Migrations 2026_12_21_000001 through 000006 add content_revisions (unique kind/item/version), media metadata and order, technical version and review fields, resource_reviews, resource_bookmarks (unique user/resource), resource_downloads, page_aliases, indexing flags, social image links, announcement priority/category/expiry and eight optional permission records. Existing approved resources start at version 1. No changes to financial or membership tables.
