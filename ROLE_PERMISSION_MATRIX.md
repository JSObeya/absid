# Role & Permission Matrix — `absid-membership-portal`

> **Governance Note:** These are proposed application roles and granular permissions designed for separation of duties. They do not represent confirmed constitutional offices and can be adjusted by an authorized Super Administrator.

## Proposed Roles (12)

1. `super_admin` — Super Administrator
2. `president` — President / Executive Chair
3. `general_secretary` — General Secretary
4. `executive_council` — Executive Council Member
5. `membership_officer` — Membership Officer
6. `finance_officer` — Finance Officer
7. `training_officer` — Training Officer
8. `welfare_officer` — Welfare Officer
9. `public_relations_officer` — Public Relations Officer
10. `auditor` — Auditor (Read-only oversight + audit/financial reports)
11. `member` — Registered Member
12. `applicant` — Applicant

---

## Permission Matrix

| Permission | Super Admin | President | Gen. Sec. | Exec. Council | Membership Off. | Finance Off. | Training Off. | Welfare Off. | PRO | Auditor | Member | Applicant |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| `admin.access` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | — | — |
| `applications.view_all` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | — | — | — | ✅ | — | — |
| `applications.issue_form` | ✅ | — | ✅ | — | ✅ | — | — | — | — | — | — | — |
| `applications.screen` | ✅ | — | ✅ | — | ✅ | — | — | — | — | — | — | — |
| `applications.endorse`* | ✅* | ✅* | ✅* | ✅* | — | — | — | — | — | — | — | — |
| `applications.record_council_decision` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |
| `applications.nominate_honorary` | ✅ | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — |
| `applications.record_honorary_conferral` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |
| `members.view_all` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | — | ✅ | — | — |
| `members.change_status` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |
| `directory.approve` | ✅ | — | ✅ | — | ✅ | — | — | — | ✅ | — | — | — |
| `finance.view` | ✅ | ✅ | ✅ | — | — | ✅ | — | — | — | ✅ | — | — |
| `finance.verify_manual_payment` | ✅ | — | — | — | — | ✅ | — | — | — | — | — | — |
| `finance.create_adjustment` | ✅ | — | — | — | — | ✅ | — | — | — | — | — | — |
| `finance.manage_fee_schedules` | ✅ | ✅ | — | — | — | ✅ | — | — | — | — | — | — |
| `certificates.issue` | ✅ | — | ✅ | — | ✅ | — | — | — | — | — | — | — |
| `certificates.revoke` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |
| `certificates.approve_templates` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |
| `training.manage` | ✅ | — | ✅ | — | — | — | ✅ | — | — | — | — | — |
| `resources.manage` | ✅ | — | ✅ | — | — | — | ✅ | — | ✅ | — | — | — |
| `resources.approve_safety` | ✅ | ✅ | ✅ | — | — | — | ✅ | — | — | — | — | — |
| `partners.manage` | ✅ | ✅ | ✅ | — | — | — | — | — | ✅ | — | — | — |
| `partners.approve_public` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |
| `welfare.view_cases` | ✅ | ✅ | — | — | — | — | — | ✅ | — | ✅ | — | — |
| `welfare.review_approve` | ✅ | ✅ | — | — | — | — | — | ✅ | — | — | — | — |
| `welfare.authorize_disbursement`** | ✅ | — | — | — | — | ✅ | — | — | — | — | — | — |
| `cms.manage` | ✅ | — | ✅ | — | — | — | — | — | ✅ | — | — | — |
| `cms.publish` | ✅ | ✅ | ✅ | — | — | — | — | — | ✅ | — | — | — |
| `reports.view` | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | — | ✅ | — | — |
| `audit_logs.view` | ✅ | ✅ | ✅ | — | — | — | — | — | — | ✅ | — | — |
| `users.manage_roles` | ✅ | — | — | — | — | — | — | — | — | — | — | — |
| `settings.manage` | ✅ | ✅ | ✅ | — | — | — | — | — | — | — | — | — |

\* `applications.endorse` additionally requires an **active `ExecutiveAppointment`** record with `can_endorse = true` and `user_id !== application.user_id`.  
\*\* Welfare approval (`welfare.review_approve`) and financial disbursement authorization (`welfare.authorize_disbursement`) are separated by permission and enforced so the same user cannot both approve and disburse unless explicitly overridden by Super Admin audit trail.

### Two-Factor Authentication Policy
- All accounts holding `admin.access` (privileged roles) are subject to mandatory TOTP 2FA enrollment/challenge enforcement (configurable via `REQUIRE_ADMIN_2FA`, enabled in production).


## 03B local development • 2026-12-21

Existing admin.access and account middleware remain mandatory. cms.manage retains combined access. Optional cms.dashboard.view grants counts only, cms.layout.manage grants layout editing, cms.media.manage grants library access, and cms.revisions.view grants history via its route. cms.publish remains necessary to release, restore or change SEO. For restricted users restoration, SEO and deletion also require cms.revisions.restore, cms.seo.manage and cms.media.delete respectively. resources.manage_categories adds category creation. resources.approve_safety allows technical review independently of authoring. Migration 000006 adds permission names only and does not synchronize existing roles.
Technical checklist and reminder configuration requires both settings.manage and resources.approve_safety. The approval permission alone can open the review library, but does not authorize resource authoring or category changes.
