<?php

namespace App\Services\Operations;

use App\Enums\MembershipStatus;
use App\Exceptions\WorkflowException;
use App\Models\Member;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WelfareCase;
use App\Models\WelfareReview;
use App\Notifications\PortalEventNotification;
use App\Services\Security\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WelfareService
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function submitCase(Member $member, array $data, ?string $documentPath = null): WelfareCase
    {
        if (! SystemSetting::getValue('welfare_enabled', false)) {
            throw new WorkflowException('Welfare submissions are currently disabled pending Association policy activation.');
        }

        if ($member->status !== MembershipStatus::Active) {
            throw new WorkflowException('Only active registered ABSID members may submit welfare applications.');
        }

        return DB::transaction(function () use ($member, $data, $documentPath) {
            $case = WelfareCase::create([
                'reference' => 'ABSID-WLF-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'member_id' => $member->id,
                'assistance_category' => $data['assistance_category'],
                'summary' => $data['summary'],
                'details' => $data['details'],
                'requested_amount_kobo' => ! empty($data['requested_amount_ngn']) ? (int) round(((float) $data['requested_amount_ngn']) * 100) : null,
                'status' => 'submitted',
                'supporting_document_path' => $documentPath,
            ]);

            $this->audit->log('welfare.case_submitted', $case, null, [
                'reference' => $case->reference,
                'category' => $case->assistance_category,
            ], $member->user);

            return $case;
        });
    }

    public function reviewCase(WelfareCase $case, User $officer, string $decision, ?int $approvedAmountKobo = null, ?string $internalNotes = null): WelfareCase
    {
        if (! $officer->can('welfare.review_approve') || ($officer->member && $officer->member->id === $case->member_id)) {
            throw new WorkflowException('You are not authorized to review or approve this welfare case.');
        }

        return DB::transaction(function () use ($case, $officer, $decision, $approvedAmountKobo, $internalNotes) {
            $locked = WelfareCase::lockForUpdate()->findOrFail($case->id);

            WelfareReview::create([
                'welfare_case_id' => $locked->id,
                'reviewer_id' => $officer->id,
                'action' => $decision,
                'comments' => $internalNotes,
            ]);

            if ($decision === 'approved') {
                $locked->update([
                    'status' => 'approved',
                    'approved_amount_kobo' => $approvedAmountKobo,
                    'reviewed_by' => $officer->id,
                    'approved_by' => $officer->id,
                    'approved_at' => now(),
                    'internal_notes' => $internalNotes,
                ]);
            } elseif ($decision === 'rejected') {
                $locked->update([
                    'status' => 'rejected',
                    'reviewed_by' => $officer->id,
                    'internal_notes' => $internalNotes,
                ]);
            } else {
                $locked->update([
                    'status' => 'under_review',
                    'reviewed_by' => $officer->id,
                    'internal_notes' => $internalNotes,
                ]);
            }

            $this->audit->log('welfare.case_reviewed', $locked, null, [
                'decision' => $decision,
                'approved_amount_kobo' => $approvedAmountKobo,
            ], $officer);

            $locked->member?->user?->notify(new PortalEventNotification(
                'Welfare Application Update',
                "Your confidential welfare case ({$locked->reference}) status has been updated to ".ucfirst(str_replace('_', ' ', $locked->status)).'.',
                'View Welfare Status',
                url('/member/welfare'),
                'welfare'
            ));

            return $locked->fresh();
        });
    }

    public function authorizeDisbursement(WelfareCase $case, User $financeOfficer, string $disbursementReference): WelfareCase
    {
        if (! $financeOfficer->can('welfare.authorize_disbursement')) {
            throw new WorkflowException('You are not authorized to record welfare disbursements.');
        }

        // Strict separation of duties between approval and disbursement
        if ($case->approved_by === $financeOfficer->id && ! $financeOfficer->hasRole('super_admin')) {
            throw new WorkflowException('Separation of duties: the officer who approved this welfare case cannot also authorize its financial disbursement.');
        }

        if ($case->status !== 'approved') {
            throw new WorkflowException('Only approved welfare cases can be marked as disbursed.');
        }

        return DB::transaction(function () use ($case, $financeOfficer, $disbursementReference) {
            $locked = WelfareCase::lockForUpdate()->findOrFail($case->id);
            $locked->update([
                'status' => 'disbursed',
                'disbursed_by' => $financeOfficer->id,
                'disbursed_at' => now(),
                'disbursement_reference' => $disbursementReference,
            ]);

            WelfareReview::create([
                'welfare_case_id' => $locked->id,
                'reviewer_id' => $financeOfficer->id,
                'action' => 'disbursed',
                'comments' => "Disbursement recorded (Ref: {$disbursementReference}).",
            ]);

            $this->audit->log('welfare.case_disbursed', $locked, null, [
                'disbursement_reference' => $disbursementReference,
                'approved_amount_kobo' => $locked->approved_amount_kobo,
            ], $financeOfficer);

            return $locked->fresh();
        });
    }
}
