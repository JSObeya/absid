<?php

namespace App\Enums;

enum InvoiceType: string
{
    case ApplicationFee = 'application_fee';
    case RegistrationFee = 'registration_fee';
    case TrainingFee = 'training_fee';

    public function label(): string
    {
        return match ($this) {
            self::ApplicationFee => 'Application Fee (Non-Refundable)',
            self::RegistrationFee => 'One-Time Registration Fee',
            self::TrainingFee => 'Training / Event Fee',
        };
    }
}
