<?php

namespace App\Services\Workflow;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ApplicationEndorsement;
use App\Models\ApplicationReview;
use App\Models\ApplicationRevision;
use App\Models\ApplicationStatusHistory;
use App\Models\CouncilDecision;
use App\Models\HonoraryConferral;
use App\Models\HonoraryNomination;
use App\Models\Invoice;
use App\Models\MembershipCategory;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\PortalEventNotification;
use App\Services\Finance\InvoiceService;
use App\Services\Security\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ApplicationWorkflowService
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly AuditLogService $audit
    ) {}

    public function startApplication(User $applicant, MembershipCategory $category, string $applicantType = 'individual'): Application
    {
        if (! $category->is_active || ! $category->allows_self_application) {
            throw new WorkflowException('This membership category is not open for self-service application.');
        }

        if ($applicant->member()->exists()) {
            throw new WorkflowException('You already hold a registered ABSID membership.');
        }

        $activeExists = Application::where('user_id', $applicant->id)
            ->whereNotIn('status', [ApplicationStatus::Rejected->value, ApplicationStatus::Withdrawn->value])
            ->exists();

        if ($activeExists) {
            throw new WorkflowException('You already have an active membership application in progress.');
        }

        $feeSchedule = $category->activeFeeSchedule()->first();
        if (! $feeSchedule) {
            throw new WorkflowException('No active fee schedule is configured for this membership category.');
        }

        return DB::transaction(function () use ($applicant, $category, $feeSchedule, $applicantType) {
            $reference = $this->generateApplicationReference();

            $application = Application::create([
                'reference' => $reference,
                'user_id' => $applicant->id,
                'membership_category_id' => $category->id,
                'fee_schedule_id' => $feeSchedule->id,
                'applicant_type' => in_array($applicantType, ['individual', 'business'], true) ? $applicantType : 'individual',
                'status' => ApplicationStatus::AwaitingApplicationFee,
                'current_revision' => 1,
            ]);

            ApplicantProfile::create([
                'application_id' => $application->id,
                'full_name' => $applicant->name,
                'email' => $applicant->email,
                'phone' => $applicant->phone,
            ]);

            $this->recordHistory($application, null, ApplicationStatus::AwaitingApplicationFee, $applicant, 'Membership application initiated.');

            $this->invoiceService->createApplicationFeeInvoice($application);

            $this->audit->log('application.created', $application, null, [
                'reference' => $application->reference,
                'category' => $category->code,
                'applicant_type' => $application->applicant_type,
            ], $applicant);

            $this->notifySafely($applicant, new PortalEventNotification(
                'Application Initiated',
                "Your {$category->name} application ({$application->reference}) has been created. Please pay your non-refundable application fee invoice to proceed.",
                'View Application',
                url('/member/dashboard'),
                'application'
            ));

            return $application->fresh(['category', 'feeSchedule', 'profile', 'invoices']);
        });
    }

    public function createHonoraryNomination(User $nominator, User $nominee, array $data): Application
    {
        if (! $nominator->can('applications.nominate_honorary')) {
            throw new WorkflowException('You are not authorized to nominate Honorary Members.');
        }

        $category = MembershipCategory::where('code', 'HON')->firstOrFail();
        $feeSchedule = $category->activeFeeSchedule()->firstOrFail();

        return DB::transaction(function () use ($nominator, $nominee, $category, $feeSchedule, $data) {
            $application = Application::create([
                'reference' => $this->generateApplicationReference(),
                'user_id' => $nominee->id,
                'membership_category_id' => $category->id,
                'fee_schedule_id' => $feeSchedule->id,
                'applicant_type' => 'individual',
                'status' => ApplicationStatus::AwaitingApplicationFee,
                'current_revision' => 1,
            ]);

            ApplicantProfile::create([
                'application_id' => $application->id,
                'full_name' => $data['nominee_name'] ?? $nominee->name,
                'email' => $data['nominee_email'] ?? $nominee->email,
                'phone' => $nominee->phone,
                'industry_involvement' => $data['service_justification'] ?? '',
            ]);

            HonoraryNomination::create([
                'application_id' => $application->id,
                'nominated_by' => $nominator->id,
                'nominee_name' => $data['nominee_name'] ?? $nominee->name,
                'nominee_email' => $data['nominee_email'] ?? $nominee->email,
                'citation' => $data['citation'],
                'service_justification' => $data['service_justification'],
                'nominated_at' => now(),
            ]);

            $this->recordHistory($application, null, ApplicationStatus::AwaitingApplicationFee, $nominator, 'Honorary Membership nomination initiated.');
            $this->invoiceService->createApplicationFeeInvoice($application);

            $this->audit->log('application.honorary_nominated', $application, null, [
                'nominee_user_id' => $nominee->id,
                'nominated_by' => $nominator->id,
            ], $nominator);

            return $application->fresh(['category', 'honoraryNomination', 'invoices']);
        });
    }

    public function markApplicationFeePaid(Application $application, ?User $actor = null): Application
    {
        return DB::transaction(function () use ($application, $actor) {
            $app = Application::lockForUpdate()->findOrFail($application->id);
            if ($app->status !== ApplicationStatus::AwaitingApplicationFee) {
                return $app;
            }

            $this->transition($app, ApplicationStatus::ApplicationFeePaid, $actor, 'Application fee payment verified.');
            $this->transition($app, ApplicationStatus::AwaitingOfficialForm, $actor, 'Queued for official application form issuance by General Secretary.');

            $app->loadMissing('user');
            $this->notifySafely($app->user, new PortalEventNotification(
                'Application Fee Verified',
                "Your application fee for {$app->reference} has been verified. The General Secretary will issue your official application form shortly.",
                'Track Application',
                url('/member/dashboard'),
                'payment'
            ));

            return $app->fresh();
        });
    }

    public function issueOfficialForm(Application $application, User $officer): Application
    {
        if (! $officer->can('applications.issue_form')) {
            throw new WorkflowException('You are not authorized to issue official application forms.');
        }

        return DB::transaction(function () use ($application, $officer) {
            $app = Application::lockForUpdate()->with(['invoices.payments'])->findOrFail($application->id);

            $hasVerifiedAppFee = $app->invoices()
                ->where('invoice_type', InvoiceType::ApplicationFee->value)
                ->where('status', InvoiceStatus::Paid->value)
                ->whereHas('payments', fn ($q) => $q->where('status', PaymentStatus::Verified->value))
                ->exists();

            if (! $hasVerifiedAppFee) {
                throw new WorkflowException('Official application form cannot be issued until the application fee payment is verified.');
            }

            if (! in_array($app->status, [ApplicationStatus::ApplicationFeePaid, ApplicationStatus::AwaitingOfficialForm], true)) {
                throw new WorkflowException("Official form cannot be issued while application is in status [{$app->status->label()}].");
            }

            $app->form_issued_at = now();
            $app->form_issued_by = $officer->id;
            $app->save();

            $this->transition($app, ApplicationStatus::Draft, $officer, 'Official application form issued.');

            $this->audit->log('application.form_issued', $app, null, [
                'reference' => $app->reference,
                'issued_by' => $officer->id,
            ], $officer);

            $app->loadMissing('user');
            $this->notifySafely($app->user, new PortalEventNotification(
                'Official Application Form Issued',
                "Your official ABSID application form for {$app->reference} is now open. Complete all required sections and submit.",
                'Open Application Form',
                url('/member/application/'.$app->id),
                'application'
            ));

            return $app->fresh();
        });
    }

    public function saveDraft(Application $application, array $profileData, User $actor, ?string $applicantType = null): Application
    {
        return DB::transaction(function () use ($application, $profileData, $actor, $applicantType) {
            $app = Application::lockForUpdate()->with('profile')->findOrFail($application->id);

            if (! $app->status->isEditableByApplicant()) {
                throw new WorkflowException('Application is not currently editable.');
            }

            if ($applicantType && in_array($applicantType, ['individual', 'business'], true)) {
                $app->applicant_type = $applicantType;
                $app->save();
            }

            $profile = $app->profile ?? ApplicantProfile::create(['application_id' => $app->id]);
            $profile->fill($profileData);
            $profile->save();

            return $app->fresh(['profile']);
        });
    }

    public function applyMaterialChange(Application $application, array $profileData, User $actor, string $changeSummary = 'Material application update'): Application
    {
        return DB::transaction(function () use ($application, $profileData, $actor, $changeSummary) {
            $app = Application::lockForUpdate()->with('profile')->findOrFail($application->id);

            $profile = $app->profile ?? ApplicantProfile::create(['application_id' => $app->id]);
            $oldSnapshot = $profile->toArray();
            $profile->fill($profileData);
            $profile->save();

            $hadEndorsements = $app->endorsements()->where('is_valid', true)->exists();

            if ($hadEndorsements) {
                $app->current_revision += 1;
                $app->save();

                $this->invalidateEndorsements($app, $changeSummary, $actor);

                ApplicationRevision::create([
                    'application_id' => $app->id,
                    'revision_number' => $app->current_revision,
                    'snapshot' => $profile->fresh()->toArray(),
                    'material_change' => true,
                    'change_summary' => $changeSummary,
                    'created_by' => $actor->id,
                ]);

                if (in_array($app->status, [
                    ApplicationStatus::PartiallyEndorsed,
                    ApplicationStatus::FullyEndorsed,
                    ApplicationStatus::AwaitingExecutiveCouncilDecision,
                ], true)) {
                    $this->transition($app, ApplicationStatus::CorrectionRequired, $actor, 'Material change invalidated prior executive endorsements; fresh review required.');
                }

                $this->audit->log('application.material_change_invalidated_endorsements', $app, $oldSnapshot, [
                    'new_revision' => $app->current_revision,
                    'change_summary' => $changeSummary,
                ], $actor);
            }

            return $app->fresh(['profile', 'endorsements']);
        });
    }

    public function submitApplication(Application $application, array $declaration, User $applicant, ?string $ipAddress = null): Application
    {
        return DB::transaction(function () use ($application, $declaration, $applicant, $ipAddress) {
            $app = Application::lockForUpdate()->with(['profile', 'category'])->findOrFail($application->id);

            if ($app->user_id !== $applicant->id) {
                throw new WorkflowException('Only the applicant can submit this application.');
            }

            if (! in_array($app->status, [ApplicationStatus::Draft, ApplicationStatus::CorrectionRequired], true)) {
                throw new WorkflowException('Application cannot be submitted from its current status.');
            }

            if (
                empty($declaration['declaration_accepted']) ||
                empty($declaration['good_character_declared']) ||
                empty($declaration['rules_accepted']) ||
                empty($declaration['privacy_acknowledged']) ||
                empty(trim((string) ($declaration['declaration_signed_name'] ?? '')))
            ) {
                throw new WorkflowException('All declarations and electronic signature name are required before submission.');
            }

            $wasResubmission = $app->status === ApplicationStatus::CorrectionRequired;
            if ($wasResubmission) {
                $app->current_revision += 1;
                $this->invalidateEndorsements($app, 'Applicant submitted revised application.', $applicant);
            }

            $app->fill([
                'declaration_accepted' => true,
                'good_character_declared' => true,
                'rules_accepted' => true,
                'privacy_acknowledged' => true,
                'declaration_signed_name' => trim((string) $declaration['declaration_signed_name']),
                'declaration_signed_at' => now(),
                'declaration_ip' => $ipAddress,
                'submitted_at' => now(),
            ]);
            $app->save();

            ApplicationRevision::updateOrCreate(
                ['application_id' => $app->id, 'revision_number' => $app->current_revision],
                [
                    'snapshot' => $app->profile?->toArray() ?? [],
                    'material_change' => $wasResubmission,
                    'change_summary' => $wasResubmission ? 'Resubmitted after correction request' : 'Initial formal submission',
                    'created_by' => $applicant->id,
                ]
            );

            $this->transition($app, ApplicationStatus::Submitted, $applicant, $wasResubmission ? 'Application resubmitted for screening.' : 'Application formally submitted.');

            $this->audit->log('application.submitted', $app, null, [
                'reference' => $app->reference,
                'revision' => $app->current_revision,
            ], $applicant);

            $this->notifySafely($applicant, new PortalEventNotification(
                'Application Submitted',
                "Your application ({$app->reference}) has been submitted and queued for preliminary screening.",
                'View Status',
                url('/member/dashboard'),
                'application'
            ));

            return $app->fresh();
        });
    }

    public function screenApplication(Application $application, User $officer, string $outcome, ?string $applicantFeedback = null, ?string $internalNotes = null): Application
    {
        if (! $officer->can('applications.screen') || $officer->id === $application->user_id) {
            throw new WorkflowException('You are not authorized to screen this application.');
        }

        return DB::transaction(function () use ($application, $officer, $outcome, $applicantFeedback, $internalNotes) {
            $app = Application::lockForUpdate()->findOrFail($application->id);

            if ($app->status === ApplicationStatus::Submitted) {
                $this->transition($app, ApplicationStatus::UnderPreliminaryReview, $officer, 'Preliminary screening started.');
            }

            if ($app->status !== ApplicationStatus::UnderPreliminaryReview) {
                throw new WorkflowException("Application cannot be screened in status [{$app->status->label()}].");
            }

            ApplicationReview::create([
                'application_id' => $app->id,
                'reviewer_id' => $officer->id,
                'review_stage' => 'preliminary_screening',
                'outcome' => $outcome,
                'internal_notes' => $internalNotes,
                'applicant_feedback' => $applicantFeedback,
                'reviewed_at' => now(),
            ]);

            if ($outcome === 'cleared') {
                $this->transition($app, ApplicationStatus::AwaitingExecutiveEndorsements, $officer, 'Preliminary screening cleared; forwarded for two Executive Council endorsements.');
                $app->loadMissing('user');
                $this->notifySafely($app->user, new PortalEventNotification(
                    'Preliminary Screening Cleared',
                    "Your application ({$app->reference}) has cleared preliminary screening and is now awaiting Executive Council endorsements.",
                    'Track Progress',
                    url('/member/dashboard'),
                    'application'
                ));
            } elseif ($outcome === 'correction_required') {
                if (empty(trim((string) $applicantFeedback))) {
                    throw new WorkflowException('Please provide clear applicant-facing guidance describing the required corrections.');
                }
                $this->transition($app, ApplicationStatus::CorrectionRequired, $officer, 'Returned to applicant for corrections.');
                // Confidential internal_notes are intentionally NOT included in applicant notification
                $app->loadMissing('user');
                $this->notifySafely($app->user, new PortalEventNotification(
                    'Action Required: Application Corrections Needed',
                    "Please update and resubmit your application ({$app->reference}). Guidance: {$applicantFeedback}",
                    'Edit Application',
                    url('/member/application/'.$app->id),
                    'application'
                ));
            } else {
                throw new WorkflowException('Invalid screening outcome.');
            }

            $this->audit->log('application.screened', $app, null, [
                'outcome' => $outcome,
                'reviewer_id' => $officer->id,
            ], $officer);

            return $app->fresh();
        });
    }

    public function endorseApplication(
        Application $application,
        User $executive,
        string $decision = 'endorsed',
        string $method = 'electronic',
        ?string $comments = null,
        ?string $signedDocumentPath = null
    ): ApplicationEndorsement {
        if ($executive->id === $application->user_id) {
            throw new WorkflowException('Self-endorsement is strictly prohibited.');
        }

        if (! $executive->can('applications.endorse')) {
            throw new WorkflowException('You do not have permission to endorse applications.');
        }

        $appointment = $executive->activeExecutiveAppointment();
        if (! $appointment) {
            throw new WorkflowException('An active, eligible Executive Council appointment is required to endorse applications.');
        }

        if ($method === 'electronic' && ! SystemSetting::getValue('electronic_endorsement_approved', true)) {
            throw new WorkflowException('Electronic endorsement is disabled pending Association approval; upload a signed endorsement document instead.');
        }

        if ($method === 'uploaded_document' && empty($signedDocumentPath)) {
            throw new WorkflowException('A signed endorsement document must be uploaded for uploaded-document endorsements.');
        }

        return DB::transaction(function () use ($application, $executive, $appointment, $decision, $method, $comments, $signedDocumentPath) {
            $app = Application::lockForUpdate()->findOrFail($application->id);

            if (! in_array($app->status, [
                ApplicationStatus::AwaitingExecutiveEndorsements,
                ApplicationStatus::PartiallyEndorsed,
            ], true)) {
                throw new WorkflowException("Application is not open for executive endorsement in status [{$app->status->label()}].");
            }

            $alreadyEndorsed = ApplicationEndorsement::where('application_id', $app->id)
                ->where('application_revision', $app->current_revision)
                ->where('executive_user_id', $executive->id)
                ->exists();

            if ($alreadyEndorsed) {
                throw new WorkflowException('You have already recorded an endorsement for this application revision.');
            }

            $endorsement = ApplicationEndorsement::create([
                'application_id' => $app->id,
                'application_revision' => $app->current_revision,
                'executive_user_id' => $executive->id,
                'executive_appointment_id' => $appointment->id,
                'executive_role_snapshot' => $appointment->title,
                'decision' => $decision === 'declined' ? 'declined' : 'endorsed',
                'endorsement_method' => $method,
                'signed_document_path' => $signedDocumentPath,
                'comments' => $comments,
                'is_valid' => true,
                'endorsed_at' => now(),
            ]);

            $validCount = $app->validEndorsementCount();

            if ($decision === 'endorsed') {
                if ($validCount === 1 && $app->status === ApplicationStatus::AwaitingExecutiveEndorsements) {
                    $this->transition($app, ApplicationStatus::PartiallyEndorsed, $executive, 'First valid Executive Council endorsement recorded (1 of 2).');
                    $app->loadMissing('user');
                    $this->notifySafely($app->user, new PortalEventNotification(
                        'Endorsement Progress (1 of 2)',
                        "Your application ({$app->reference}) has received 1 of 2 required Executive Council endorsements.",
                        'View Status',
                        url('/member/dashboard'),
                        'application'
                    ));
                } elseif ($validCount >= 2) {
                    if ($app->status === ApplicationStatus::AwaitingExecutiveEndorsements) {
                        $this->transition($app, ApplicationStatus::PartiallyEndorsed, $executive, 'First endorsement milestone.');
                    }
                    $this->transition($app, ApplicationStatus::FullyEndorsed, $executive, 'Two distinct Executive Council endorsements recorded (2 of 2).');
                    $this->transition($app, ApplicationStatus::AwaitingExecutiveCouncilDecision, $executive, 'Queued for formal Executive Council approval review (endorsements do not auto-approve).');
                    $app->loadMissing('user');
                    $this->notifySafely($app->user, new PortalEventNotification(
                        'Endorsements Complete — Awaiting Council Review',
                        "Your application ({$app->reference}) has received both required Executive Council endorsements and is now queued for Executive Council review.",
                        'View Status',
                        url('/member/dashboard'),
                        'application'
                    ));
                }
            }

            $this->audit->log('application.endorsed', $app, null, [
                'endorsement_id' => $endorsement->id,
                'executive_user_id' => $executive->id,
                'executive_title' => $appointment->title,
                'decision' => $endorsement->decision,
                'revision' => $app->current_revision,
                'valid_count' => $validCount,
            ], $executive);

            return $endorsement;
        });
    }

    public function recordCouncilDecision(
        Application $application,
        User $officer,
        string $decision,
        ?string $meetingReference = null,
        ?string $meetingDate = null,
        ?string $summary = null
    ): CouncilDecision {
        if (! $officer->can('applications.record_council_decision') || $officer->id === $application->user_id) {
            throw new WorkflowException('You are not authorized to record Executive Council decisions for this application.');
        }

        return DB::transaction(function () use ($application, $officer, $decision, $meetingReference, $meetingDate, $summary) {
            $app = Application::lockForUpdate()->with('category')->findOrFail($application->id);

            if (! in_array($app->status, [
                ApplicationStatus::FullyEndorsed,
                ApplicationStatus::AwaitingExecutiveCouncilDecision,
            ], true)) {
                throw new WorkflowException('Executive Council decision can only be recorded after two distinct valid executive endorsements.');
            }

            if ($app->validEndorsementCount() < 2) {
                throw new WorkflowException('At least two distinct valid Executive Council endorsements for the current application revision are strictly required before council approval.');
            }

            if ($app->status === ApplicationStatus::FullyEndorsed) {
                $this->transition($app, ApplicationStatus::AwaitingExecutiveCouncilDecision, $officer, 'Entered Executive Council decision review.');
            }

            $record = CouncilDecision::create([
                'application_id' => $app->id,
                'decision' => $decision,
                'meeting_reference' => $meetingReference,
                'meeting_date' => $meetingDate,
                'summary' => $summary,
                'recorded_by' => $officer->id,
                'decided_at' => now(),
            ]);

            if ($decision === 'approved') {
                if ($app->category->requires_general_body_conferral) {
                    $this->transition($app, ApplicationStatus::AwaitingGeneralBodyConferral, $officer, 'Executive Council cleared Honorary nomination; awaiting General Body conferral resolution.');
                    $app->loadMissing('user');
                    $this->notifySafely($app->user, new PortalEventNotification(
                        'Awaiting General Body Conferral',
                        "Your Honorary Membership nomination ({$app->reference}) has cleared Executive Council review and awaits General Body conferral.",
                        'View Status',
                        url('/member/dashboard'),
                        'application'
                    ));
                } else {
                    $app->approved_at = now();
                    $app->save();
                    $this->transition($app, ApplicationStatus::Approved, $officer, 'Formally approved by Executive Council.');
                    $this->transition($app, ApplicationStatus::AwaitingRegistrationFee, $officer, 'One-time registration fee invoice generated.');
                    $this->invoiceService->createRegistrationFeeInvoice($app);

                    $app->loadMissing('user');
                    $this->notifySafely($app->user, new PortalEventNotification(
                        'Application Approved — Registration Fee Ready',
                        "Congratulations! Your ABSID membership application ({$app->reference}) has been approved by the Executive Council. Please pay your one-time ₦10,000 registration fee to complete registration.",
                        'Pay Registration Fee',
                        url('/member/invoices'),
                        'application'
                    ));
                }
            } elseif ($decision === 'rejected') {
                $app->rejected_at = now();
                $app->save();
                $this->transition($app, ApplicationStatus::Rejected, $officer, 'Application rejected by Executive Council.');
                $app->loadMissing('user');
                $this->notifySafely($app->user, new PortalEventNotification(
                    'Application Decision Notice',
                    "Your ABSID membership application ({$app->reference}) was not approved by the Executive Council.",
                    'View Details',
                    url('/member/dashboard'),
                    'application'
                ));
            } elseif ($decision === 'deferred') {
                $this->invalidateEndorsements($app, 'Returned by Executive Council for correction/revision.', $officer);
                $this->transition($app, ApplicationStatus::CorrectionRequired, $officer, 'Returned by Executive Council for revision.');
            } else {
                throw new WorkflowException('Invalid council decision.');
            }

            $this->audit->log('application.council_decision_recorded', $app, null, [
                'decision' => $decision,
                'meeting_reference' => $meetingReference,
                'recorded_by' => $officer->id,
            ], $officer);

            return $record;
        });
    }

    public function recordHonoraryConferral(
        Application $application,
        User $officer,
        string $decision,
        string $meetingReference,
        string $conferralDate,
        ?string $resolutionSummary = null
    ): HonoraryConferral {
        if (! $officer->can('applications.record_honorary_conferral') || $officer->id === $application->user_id) {
            throw new WorkflowException('You are not authorized to record General Body conferral decisions.');
        }

        return DB::transaction(function () use ($application, $officer, $decision, $meetingReference, $conferralDate, $resolutionSummary) {
            $app = Application::lockForUpdate()->with('category')->findOrFail($application->id);

            if (! $app->category->requires_general_body_conferral) {
                throw new WorkflowException('General Body conferral applies only to Honorary Membership applications.');
            }

            if ($app->status !== ApplicationStatus::AwaitingGeneralBodyConferral) {
                throw new WorkflowException('Application must be in Awaiting General Body Conferral state.');
            }

            $conferral = HonoraryConferral::create([
                'application_id' => $app->id,
                'decision' => $decision === 'conferred' ? 'conferred' : 'declined',
                'general_body_meeting_reference' => $meetingReference,
                'conferral_date' => $conferralDate,
                'resolution_summary' => $resolutionSummary,
                'recorded_by' => $officer->id,
            ]);

            if ($conferral->decision === 'conferred') {
                $app->approved_at = now();
                $app->save();
                $this->transition($app, ApplicationStatus::Approved, $officer, "General Body conferral recorded ({$meetingReference}).");
                $this->transition($app, ApplicationStatus::AwaitingRegistrationFee, $officer, 'One-time registration fee invoice generated following General Body conferral.');
                $this->invoiceService->createRegistrationFeeInvoice($app);

                $app->loadMissing('user');
                $this->notifySafely($app->user, new PortalEventNotification(
                    'Honorary Membership Conferred',
                    "General Body conferral ({$meetingReference}) has been recorded for {$app->reference}. You may now complete your one-time registration fee.",
                    'View Invoice',
                    url('/member/invoices'),
                    'application'
                ));
            } else {
                $app->rejected_at = now();
                $app->save();
                $this->transition($app, ApplicationStatus::Rejected, $officer, 'Honorary Membership conferral declined by General Body.');
            }

            $this->audit->log('application.honorary_conferral_recorded', $app, null, [
                'decision' => $conferral->decision,
                'meeting_reference' => $meetingReference,
                'conferral_date' => $conferralDate,
            ], $officer);

            return $conferral;
        });
    }

    public function withdrawApplication(Application $application, User $actor, ?string $reason = null): Application
    {
        if ($application->user_id !== $actor->id && ! $actor->can('applications.screen')) {
            throw new WorkflowException('You are not authorized to withdraw this application.');
        }

        return DB::transaction(function () use ($application, $actor, $reason) {
            $app = Application::lockForUpdate()->findOrFail($application->id);
            $this->transition($app, ApplicationStatus::Withdrawn, $actor, $reason ?: 'Application withdrawn by applicant.');
            $this->invalidateEndorsements($app, 'Application withdrawn.', $actor);

            $this->audit->log('application.withdrawn', $app, null, [
                'reference' => $app->reference,
                'reason' => $reason ?: 'Withdrawn by applicant',
            ], $actor);

            return $app->fresh();
        });
    }

    public function transition(Application $application, ApplicationStatus $target, ?User $actor = null, ?string $reason = null, ?array $metadata = null): Application
    {
        $from = $application->status;
        if (! $from->canTransitionTo($target)) {
            throw new WorkflowException("Illegal application status transition from [{$from->value}] to [{$target->value}].");
        }

        $application->status = $target;
        $application->save();

        $this->recordHistory($application, $from, $target, $actor, $reason, $metadata);

        return $application;
    }

    public function invalidateEndorsements(Application $application, string $reason, ?User $actor = null): int
    {
        return ApplicationEndorsement::where('application_id', $application->id)
            ->where('is_valid', true)
            ->update([
                'is_valid' => false,
                'invalidated_at' => now(),
                'invalidation_reason' => mb_substr($reason, 0, 255),
            ]);
    }

    private function recordHistory(Application $application, ?ApplicationStatus $from, ApplicationStatus $to, ?User $actor, ?string $reason = null, ?array $metadata = null): void
    {
        ApplicationStatusHistory::create([
            'application_id' => $application->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'changed_by' => $actor?->id,
            'reason' => $reason,
            'metadata' => $metadata,
        ]);
    }

    private function notifySafely(?User $user, PortalEventNotification $notification): void
    {
        if (! $user) {
            return;
        }

        DB::afterCommit(function () use ($user, $notification) {
            try {
                $user->notify($notification);
            } catch (\Throwable $e) {
                Log::warning('Workflow notification dispatch failed after commit (state preserved).', [
                    'user_id' => $user->id,
                    'title' => $notification->title,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    private function generateApplicationReference(): string
    {
        do {
            $ref = 'ABSID-APP-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Application::where('reference', $ref)->exists());

        return $ref;
    }
}
