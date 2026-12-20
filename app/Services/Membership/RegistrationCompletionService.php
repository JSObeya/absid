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
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class RegistrationCompletionService
{
    public const MAX_SEQUENCE_RETRIES = 50;

    public const DEFAULT_FORMAT = 'ABSID/{CODE}/{YYYY}/{SEQ}';

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly CertificateService $certificateService
    ) {}

    /**
     * Validate registration number format strictly before saving or generating numbers.
     */
    public static function validateRegistrationFormat(string $format): string
    {
        $trimmed = trim($format);

        if ($trimmed === '') {
            throw new WorkflowException('Registration number format cannot be empty. Example: '.self::DEFAULT_FORMAT);
        }

        if (strlen($trimmed) > 64) {
            throw new WorkflowException('Registration number format must not exceed 64 characters.');
        }

        if (! str_contains($trimmed, '{SEQ}')) {
            throw new WorkflowException('Registration number format must include the mandatory {SEQ} sequence placeholder.');
        }

        // Only allow uppercase alphanumeric, '/', '-', '_', and valid placeholders
        if (! preg_match('/^[A-Za-z0-9\/\-_{}]+$/', $trimmed)) {
            throw new WorkflowException('Registration number format contains unsupported characters.');
        }

        preg_match_all('/\{[^}]*\}/', $trimmed, $matches);
        $allowed = ['{CODE}', '{YYYY}', '{SEQ}'];
        foreach ($matches[0] as $placeholder) {
            if (! in_array($placeholder, $allowed, true)) {
                throw new WorkflowException("Unsupported registration format placeholder [{$placeholder}]. Allowed: {CODE}, {YYYY}, {SEQ}.");
            }
        }

        // Ensure balanced braces (no stray '{' or '}')
        $withoutPlaceholders = str_replace($allowed, '', $trimmed);
        if (str_contains($withoutPlaceholders, '{') || str_contains($withoutPlaceholders, '}')) {
            throw new WorkflowException('Registration number format has malformed braces.');
        }

        return $trimmed;
    }

    public function completeRegistration(Application $application, ?User $actor = null): Member
    {
        $result = DB::transaction(function () use ($application, $actor) {
            $app = Application::lockForUpdate()
                ->with(['user', 'category', 'profile', 'honoraryConferral'])
                ->findOrFail($application->id);

            // Idempotency: return existing member if already completed
            if ($app->member()->exists()) {
                return ['member' => $app->member()->first(), 'created' => false, 'app' => $app];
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

            $this->audit->log('membership.registration_completed', $member, null, [
                'registration_number' => $regNumber,
                'application_reference' => $app->reference,
                'category' => $app->category->code,
            ], $actor);

            return ['member' => $member, 'created' => true, 'app' => $app];
        });

        /** @var Member $member */
        $member = $result['member'];
        /** @var Application $app */
        $app = $result['app'];

        if ($result['created']) {
            // Isolate certificate & ID card issuance so template or PDF errors NEVER roll back verified payment or member creation
            $this->attemptPostRegistrationDocuments($member, $actor);

            // Isolate notification dispatch so email/queue transport failures NEVER roll back completed registration
            $this->notifySafely($app->user, new PortalEventNotification(
                'Welcome to ABSID — Membership Registration Complete',
                "Your ABSID membership is now active! Your official Registration Number is {$member->registration_number}. You now have full access to your Member Dashboard.",
                'Open Member Dashboard',
                url('/member/dashboard'),
                'membership'
            ));
        }

        return $member->fresh(['category', 'activeCertificate', 'activeIdCard']);
    }

    public function generateUniqueRegistrationNumber(string $categoryCode, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $code = strtoupper(trim($categoryCode));

        if ($code === '' || ! preg_match('/^[A-Z0-9]{2,12}$/', $code)) {
            throw new WorkflowException("Invalid membership category code [{$categoryCode}] for registration numbering.");
        }

        $format = self::validateRegistrationFormat(
            (string) SystemSetting::getValue('reg_number_format', self::DEFAULT_FORMAT)
        );

        // Concurrency-safe sequence initialization & row lock
        $sequence = $this->acquireLockedSequenceRow($code, $year);

        $attempts = 0;
        $candidate = null;

        while ($attempts < self::MAX_SEQUENCE_RETRIES) {
            $attempts++;
            $sequence->last_number += 1;
            $padded = str_pad((string) $sequence->last_number, 6, '0', STR_PAD_LEFT);
            $possible = str_replace(
                ['{CODE}', '{YYYY}', '{SEQ}'],
                [$code, (string) $year, $padded],
                $format
            );

            if (! Member::where('registration_number', $possible)->exists()) {
                $candidate = $possible;
                break;
            }
        }

        if ($candidate === null) {
            throw new WorkflowException(
                'Unable to allocate a unique membership registration number after '.self::MAX_SEQUENCE_RETRIES.' attempts. Verify registration format configuration.'
            );
        }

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

    private function acquireLockedSequenceRow(string $code, int $year): RegistrationSequence
    {
        $sequence = RegistrationSequence::lockForUpdate()
            ->where('category_code', $code)
            ->where('year', $year)
            ->first();

        if ($sequence) {
            return $sequence;
        }

        try {
            $created = RegistrationSequence::create([
                'category_code' => $code,
                'year' => $year,
                'last_number' => 0,
            ]);

            return RegistrationSequence::lockForUpdate()->findOrFail($created->id);
        } catch (QueryException $e) {
            // Concurrent transaction inserted the sequence row first; re-fetch with lock
            $existing = RegistrationSequence::lockForUpdate()
                ->where('category_code', $code)
                ->where('year', $year)
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $e;
        }
    }

    private function attemptPostRegistrationDocuments(Member $member, ?User $actor): void
    {
        // 1. Certificate (independent readiness check)
        if ($this->certificateService->isCertificateReady()) {
            try {
                $this->certificateService->issueCertificate($member, $actor);
            } catch (\Throwable $e) {
                Log::error('Automatic certificate issuance deferred after registration.', [
                    'member_id' => $member->id,
                    'registration_number' => $member->registration_number,
                    'error' => $e->getMessage(),
                ]);
                $this->audit->log('document.issuance_failed', $member, null, [
                    'document_type' => 'certificate',
                    'reason' => $e->getMessage(),
                ], $actor);
            }
        } else {
            $this->audit->log('document.issuance_pending', $member, null, [
                'document_type' => 'certificate',
                'reason' => 'Certificate template or authorized signatory not yet approved.',
            ], $actor);
        }

        // 2. Identification Card (independent readiness check)
        if ($this->certificateService->isIdCardReady($member->applicant_type)) {
            try {
                $this->certificateService->issueIdCard($member, $actor);
            } catch (\Throwable $e) {
                Log::error('Automatic ID card issuance deferred after registration.', [
                    'member_id' => $member->id,
                    'registration_number' => $member->registration_number,
                    'error' => $e->getMessage(),
                ]);
                $this->audit->log('document.issuance_failed', $member, null, [
                    'document_type' => 'id_card',
                    'reason' => $e->getMessage(),
                ], $actor);
            }
        } else {
            $this->audit->log('document.issuance_pending', $member, null, [
                'document_type' => 'id_card',
                'reason' => 'ID card template or authorized signatory not yet approved.',
            ], $actor);
        }
    }

    private function notifySafely(?User $user, PortalEventNotification $notification): void
    {
        if (! $user) {
            return;
        }

        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('Post-registration notification dispatch failed (registration preserved).', [
                'user_id' => $user->id,
                'title' => $notification->title,
                'error' => $e->getMessage(),
            ]);
        }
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
