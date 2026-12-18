<?php

namespace App\Services\Membership;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Member;
use App\Models\MembershipStatusHistory;
use App\Models\RegistrationSequence;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\PortalEventNotification;
use App\Services\Document\CertificateService;
use App\Services\Security\AuditLogService;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RegistrationCompletionService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly CertificateService $certificateService
    ) {}

    public function completeRegistration(Application $application, ?User $actor = null): Member
    {
        return DB::transaction(function () use ($application, $actor) {
            $app = Application::lockForUpdate()
                ->with(['user', 'category', 'profile', 'honoraryConferral'])
                ->findOrFail($application->id);

            // Idempotency: return existing member if already completed
            if ($app->member()->exists()) {
                return $app->member()->first();
            }

            if (! in_array($app->status, [
                ApplicationStatus::AwaitingRegistrationFee,
                ApplicationStatus::RegistrationFeePaid,
            ], true)) {
                throw new WorkflowException("Registration cannot be completed from application status [{$app->status->label()}].");
            }

            if ($app->category->requires_general_body_conferral && $app->honoraryConferral?->decision !== 'conferred') {
                throw new WorkflowException('Honorary Membership cannot be completed without a recorded General Body conferral.');
            }

            $hasVerifiedRegFee = $app->invoices()
                ->where('invoice_type', InvoiceType::RegistrationFee->value)
                ->where('status', InvoiceStatus::Paid->value)
                ->whereHas('payments', fn ($q) => $q->where('status', PaymentStatus::Verified->value))
                ->exists();

            if (! $hasVerifiedRegFee) {
                throw new WorkflowException('Verified one-time registration fee payment is required before issuing a membership registration number.');
            }

            if ($app->status === ApplicationStatus::AwaitingRegistrationFee) {
                $this->recordStatus($app, ApplicationStatus::RegistrationFeePaid, $actor, 'One-time registration fee payment verified.');
            }

            $regNumber = $this->generateUniqueRegistrationNumber($app->category->code);

            $member = Member::create([
                'user_id' => $app->user_id,
                'application_id' => $app->id,
                'membership_category_id' => $app->membership_category_id,
                'registration_number' => $regNumber,
                'applicant_type' => $app->applicant_type,
                'display_name' => $app->displayName(),
                'state' => $app->profile?->state,
                'lga' => $app->profile?->lga,
                'status' => MembershipStatus::Active,
                'registered_at' => now(),
                'is_demo' => $app->is_demo,
            ]);

            MembershipStatusHistory::create([
                'member_id' => $member->id,
                'from_status' => null,
                'to_status' => MembershipStatus::Active->value,
                'changed_by' => $actor?->id,
                'reason' => 'Initial membership registration completed.',
            ]);

            $app->completed_at = now();
            $this->recordStatus($app, ApplicationStatus::RegistrationCompleted, $actor, "Registration completed. Assigned registration number {$regNumber}.");

            if ($app->user && Role::where('name', 'member')->exists()) {
                $app->user->assignRole('member');
            }

            // Issue certificate and ID card automatically ONLY IF approved templates & signatories exist
            if ($this->certificateService->canIssueProductionDocuments()) {
                $this->certificateService->issueCertificate($member, $actor);
                $this->certificateService->issueIdCard($member, $actor);
            }

            $this->audit->log('membership.registration_completed', $member, null, [
                'registration_number' => $regNumber,
                'application_reference' => $app->reference,
                'category' => $app->category->code,
            ], $actor);

            $app->user?->notify(new PortalEventNotification(
                'Welcome to ABSID — Membership Registration Complete',
                "Your ABSID membership is now active! Your official Registration Number is {$regNumber}. You now have full access to your Member Dashboard.",
                'Open Member Dashboard',
                url('/member/dashboard'),
                'membership'
            ));

            return $member->fresh(['category', 'activeCertificate', 'activeIdCard']);
        });
    }

    public function generateUniqueRegistrationNumber(string $categoryCode, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $code = strtoupper($categoryCode);

        // Transaction-safe sequence row lock prevents duplicates under concurrent registrations
        $sequence = RegistrationSequence::lockForUpdate()
            ->where('category_code', $code)
            ->where('year', $year)
            ->first();

        if (! $sequence) {
            $sequence = RegistrationSequence::create([
                'category_code' => $code,
                'year' => $year,
                'last_number' => 0,
            ]);
            $sequence = RegistrationSequence::lockForUpdate()->findOrFail($sequence->id);
        }

        $format = (string) SystemSetting::getValue('reg_number_format', 'ABSID/{CODE}/{YYYY}/{SEQ}');

        do {
            $sequence->last_number += 1;
            $padded = str_pad((string) $sequence->last_number, 6, '0', STR_PAD_LEFT);
            $candidate = str_replace(
                ['{CODE}', '{YYYY}', '{SEQ}'],
                [$code, (string) $year, $padded],
                $format
            );
        } while (Member::where('registration_number', $candidate)->exists());

        $sequence->save();

        return $candidate;
    }

    public function changeMembershipStatus(
        Member $member,
        MembershipStatus $newStatus,
        User $officer,
        string $reason,
        ?string $resolutionReference = null
    ): Member {
        if (! $officer->can('members.change_status')) {
            throw new WorkflowException('You are not authorized to change membership status.');
        }

        return DB::transaction(function () use ($member, $newStatus, $officer, $reason, $resolutionReference) {
            $locked = Member::lockForUpdate()->findOrFail($member->id);
            $previous = $locked->status;

            if ($previous === $newStatus) {
                return $locked;
            }

            $locked->status = $newStatus;
            $locked->status_changed_at = now();
            $locked->save();

            MembershipStatusHistory::create([
                'member_id' => $locked->id,
                'from_status' => $previous->value,
                'to_status' => $newStatus->value,
                'changed_by' => $officer->id,
                'reason' => $reason,
                'resolution_reference' => $resolutionReference,
            ]);

            if ($newStatus === MembershipStatus::Revoked) {
                $locked->certificates()->where('status', 'active')->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                    'revoked_by' => $officer->id,
                    'revocation_reason' => 'Membership revoked: '.$reason,
                ]);
                $locked->idCards()->where('status', 'active')->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                    'revocation_reason' => 'Membership revoked: '.$reason,
                ]);
                $locked->directoryListing()->update(['approval_status' => 'rejected', 'consent_given' => false]);
            }

            $this->audit->log('membership.status_changed', $locked, ['status' => $previous->value], [
                'status' => $newStatus->value,
                'reason' => $reason,
                'resolution_reference' => $resolutionReference,
            ], $officer);

            return $locked->fresh();
        });
    }

    private function recordStatus(Application $app, ApplicationStatus $to, ?User $actor, string $reason): void
    {
        $from = $app->status;
        $app->status = $to;
        $app->save();

        ApplicationStatusHistory::create([
            'application_id' => $app->id,
            'from_status' => $from->value,
            'to_status' => $to->value,
            'changed_by' => $actor?->id,
            'reason' => $reason,
        ]);
    }
}
