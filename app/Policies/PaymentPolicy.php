<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $user->id === $payment->user_id || $user->can('finance.view');
    }

    public function verifyManual(User $user, Payment $payment): bool
    {
        return $user->can('finance.verify_manual_payment') && $user->id !== $payment->user_id;
    }

    public function adjust(User $user, Payment $payment): bool
    {
        return $user->can('finance.create_adjustment');
    }
}
