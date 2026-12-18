<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Initiated = 'initiated';
    case PendingReview = 'pending_review';
    case Verified = 'verified';
    case Failed = 'failed';
    case Abandoned = 'abandoned';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Initiated => 'Initiated',
            self::PendingReview => 'Pending Manual Review',
            self::Verified => 'Verified',
            self::Failed => 'Failed',
            self::Abandoned => 'Abandoned',
            self::Reversed => 'Reversed',
        };
    }
}
