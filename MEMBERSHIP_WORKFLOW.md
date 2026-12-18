# Membership Application, Endorsement & Approval Workflow

## 1. Controlled Application State Machine

All transitions are enforced exclusively inside `App\Services\Workflow\ApplicationStateMachine` within database transactions. Illegal transitions throw `InvalidApplicationTransitionException` and are blocked across web routes, Livewire actions, and APIs.

```mermaid
stateDiagram-v2
    [*] --> awaiting_application_fee : Application Created
    awaiting_application_fee --> application_fee_paid : Verified App Fee Payment
    awaiting_application_fee --> withdrawn : Applicant Withdraws

    application_fee_paid --> awaiting_official_form : Auto / Queue for Gen. Sec.
    awaiting_official_form --> draft : Gen. Secretary Issues Official Form

    draft --> submitted : Applicant Submits Signed Form
    draft --> withdrawn : Applicant Withdraws

    submitted --> under_preliminary_review : Officer Begins Screening
    under_preliminary_review --> correction_required : Screening Requests Fixes
    under_preliminary_review --> awaiting_executive_endorsements : Screening Cleared

    correction_required --> submitted : Applicant Resubmits (New Revision)
    correction_required --> withdrawn : Applicant Withdraws

    awaiting_executive_endorsements --> partially_endorsed : 1st Valid Exec Endorsement
    partially_endorsed --> fully_endorsed : 2nd Distinct Exec Endorsement
    partially_endorsed --> correction_required : Material Edit / Returned (Invalidates Endorsements)
    fully_endorsed --> awaiting_executive_council_decision : Queued for Council Review
    fully_endorsed --> correction_required : Material Edit / Returned (Invalidates Endorsements)

    awaiting_executive_council_decision --> approved : Council Approves (PRO / ASS)
    awaiting_executive_council_decision --> awaiting_general_body_conferral : Council Approves (HON Only)
    awaiting_executive_council_decision --> rejected : Council Rejects
    awaiting_executive_council_decision --> correction_required : Council Returns for Revision

    awaiting_general_body_conferral --> approved : General Body Conferral Recorded
    awaiting_general_body_conferral --> rejected : General Body Declines

    approved --> awaiting_registration_fee : Registration Invoice Issued (₦10,000)
    awaiting_registration_fee --> registration_fee_paid : Verified Reg Fee Payment
    registration_fee_paid --> registration_completed : Atomic Reg No., Member, Cert & ID Setup
```

---

## 2. Hard Governance Invariants (Enforced in Code & DB)

1. **Application Fee Before Official Form:** `issueOfficialForm()` verifies a `verified` payment exists for the application's `application_fee` invoice.
2. **No Self-Service Honorary Membership:** `HON` category has `allows_self_application = false`. Honorary applications can only be initiated via the controlled Nomination workflow by authorized officers.
3. **Two Distinct Executive Endorsements:**
   - Endorser must hold `applications.endorse` permission AND an active `ExecutiveAppointment` with `can_endorse = true`.
   - Endorser cannot be the applicant (`executive_user_id !== application.user_id`).
   - Database unique index on `(application_id, executive_user_id, application_revision)` prevents duplicate endorsements by the same executive.
   - Exactly **2 distinct valid endorsements** for `current_revision` are required to reach `fully_endorsed`.
4. **Endorsements ≠ Approval:** Reaching `fully_endorsed` never automatically approves an application. A separate `CouncilDecision` record must be logged by an authorized officer (`applications.record_council_decision`).
5. **Material Change Invalidation:** If an applicant edits profile/professional data after an endorsement exists, `current_revision` increments, all prior endorsements are flagged `is_valid = false` with timestamp and reason, and the application returns to fresh screening/endorsement.
6. **Honorary General Body Conferral:** Honorary applications require a recorded `HonoraryConferral` (including General Body meeting/resolution reference and conferral date) before entering `approved`.
7. **Registration Fee Strictly Post-Approval:** `InvoiceService::createRegistrationFeeInvoice()` refuses any application not in `approved` state.
8. **Atomic Registration Completion:** Inside `DB::transaction()`:
   - Locks `registration_sequences` row (`lockForUpdate()`) for `(category_code, year)`.
   - Increments sequence and formats `ABSID/{CODE}/{YYYY}/{000001}` (configurable pattern, globally unique).
   - Creates `Member` with `status = active`.
   - Transitions application to `registration_completed`.
   - Logs immutable `AuditLog` entries and dispatches completion notification.

---

## 3. Membership Lifecycle States

- **`active`**: Full member privileges (dashboard, certificate/ID downloads once approved templates exist, directory opt-in, member resources, welfare eligibility per policy).
- **`suspended`**: Restricted administrative action requiring `members.change_status`, documented reason, and resolution reference. Public verification displays status clearly.
- **`revoked`**: Restricted administrative action; revokes active certificates/ID cards and removes from public directory.
- **`archived`**: Historical retention state; registration number is **never reused**.
