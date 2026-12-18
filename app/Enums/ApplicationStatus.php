<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case AwaitingApplicationFee = 'awaiting_application_fee';
    case ApplicationFeePaid = 'application_fee_paid';
    case AwaitingOfficialForm = 'awaiting_official_form';
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderPreliminaryReview = 'under_preliminary_review';
    case CorrectionRequired = 'correction_required';
    case AwaitingExecutiveEndorsements = 'awaiting_executive_endorsements';
    case PartiallyEndorsed = 'partially_endorsed';
    case FullyEndorsed = 'fully_endorsed';
    case AwaitingExecutiveCouncilDecision = 'awaiting_executive_council_decision';
    case AwaitingGeneralBodyConferral = 'awaiting_general_body_conferral';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case AwaitingRegistrationFee = 'awaiting_registration_fee';
    case RegistrationFeePaid = 'registration_fee_paid';
    case RegistrationCompleted = 'registration_completed';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingApplicationFee => 'Awaiting Application Fee',
            self::ApplicationFeePaid => 'Application Fee Paid',
            self::AwaitingOfficialForm => 'Awaiting Official Form',
            self::Draft => 'Draft (Form Issued)',
            self::Submitted => 'Submitted',
            self::UnderPreliminaryReview => 'Under Preliminary Review',
            self::CorrectionRequired => 'Correction Required',
            self::AwaitingExecutiveEndorsements => 'Awaiting Executive Endorsements',
            self::PartiallyEndorsed => 'Partially Endorsed (1 of 2)',
            self::FullyEndorsed => 'Fully Endorsed (2 of 2)',
            self::AwaitingExecutiveCouncilDecision => 'Awaiting Executive Council Decision',
            self::AwaitingGeneralBodyConferral => 'Awaiting General Body Conferral',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::AwaitingRegistrationFee => 'Awaiting Registration Fee',
            self::RegistrationFeePaid => 'Registration Fee Paid',
            self::RegistrationCompleted => 'Registration Completed',
            self::Withdrawn => 'Withdrawn',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::RegistrationCompleted, self::Approved, self::FullyEndorsed, self::RegistrationFeePaid => 'emerald',
            self::AwaitingApplicationFee, self::AwaitingRegistrationFee, self::CorrectionRequired => 'amber',
            self::Rejected, self::Withdrawn => 'rose',
            self::PartiallyEndorsed, self::AwaitingExecutiveEndorsements, self::AwaitingExecutiveCouncilDecision, self::AwaitingGeneralBodyConferral => 'indigo',
            default => 'slate',
        };
    }

    public function nextActionForApplicant(): string
    {
        return match ($this) {
            self::AwaitingApplicationFee => 'Pay your non-refundable application fee invoice to proceed.',
            self::ApplicationFeePaid, self::AwaitingOfficialForm => 'Your application fee is verified. Awaiting issuance of the official application form by the General Secretary.',
            self::Draft => 'Complete all sections of the official application form, upload supporting documents, and submit.',
            self::Submitted => 'Your application has been submitted and is queued for preliminary screening.',
            self::UnderPreliminaryReview => 'Your application is currently undergoing preliminary screening.',
            self::CorrectionRequired => 'Review the requested corrections, update your application, and resubmit.',
            self::AwaitingExecutiveEndorsements => 'Preliminary screening cleared. Awaiting two distinct Executive Council endorsements.',
            self::PartiallyEndorsed => '1 of 2 Executive Council endorsements recorded. Awaiting a second distinct endorsement.',
            self::FullyEndorsed, self::AwaitingExecutiveCouncilDecision => 'Two endorsements completed. Awaiting formal Executive Council approval decision.',
            self::AwaitingGeneralBodyConferral => 'Executive Council review completed. Awaiting General Body conferral resolution for Honorary Membership.',
            self::Approved, self::AwaitingRegistrationFee => 'Congratulations! Your application is approved. Pay your one-time ₦10,000 registration fee to complete registration.',
            self::RegistrationFeePaid => 'Registration fee verified. Finalizing your official membership registration.',
            self::RegistrationCompleted => 'Registration completed! Your official membership is now active.',
            self::Rejected => 'Your application was not approved. Please review the decision notice for details.',
            self::Withdrawn => 'This application has been withdrawn.',
        };
    }

    public function isEditableByApplicant(): bool
    {
        return in_array($this, [
            self::Draft,
            self::CorrectionRequired,
        ], true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::AwaitingApplicationFee => [self::ApplicationFeePaid, self::Withdrawn],
            self::ApplicationFeePaid => [self::AwaitingOfficialForm, self::Draft],
            self::AwaitingOfficialForm => [self::Draft, self::Withdrawn],
            self::Draft => [self::Submitted, self::Withdrawn],
            self::Submitted => [self::UnderPreliminaryReview, self::CorrectionRequired, self::Withdrawn],
            self::UnderPreliminaryReview => [self::CorrectionRequired, self::AwaitingExecutiveEndorsements, self::Rejected],
            self::CorrectionRequired => [self::Submitted, self::Withdrawn],
            self::AwaitingExecutiveEndorsements => [self::PartiallyEndorsed, self::CorrectionRequired, self::Rejected],
            self::PartiallyEndorsed => [self::FullyEndorsed, self::AwaitingExecutiveEndorsements, self::CorrectionRequired, self::Rejected],
            self::FullyEndorsed => [self::AwaitingExecutiveCouncilDecision, self::CorrectionRequired],
            self::AwaitingExecutiveCouncilDecision => [self::Approved, self::AwaitingGeneralBodyConferral, self::Rejected, self::CorrectionRequired],
            self::AwaitingGeneralBodyConferral => [self::Approved, self::Rejected],
            self::Approved => [self::AwaitingRegistrationFee],
            self::AwaitingRegistrationFee => [self::RegistrationFeePaid, self::Withdrawn],
            self::RegistrationFeePaid => [self::RegistrationCompleted],
            self::RegistrationCompleted, self::Rejected, self::Withdrawn => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
