<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WelfareCase;

class WelfareCasePolicy
{
    public function view(User $user, WelfareCase $case): bool
    {
        if ($user->member && $user->member->id === $case->member_id) {
            return true;
        }

        return $user->can('welfare.view_cases') || $user->can('welfare.authorize_disbursement');
    }

    public function review(User $user, WelfareCase $case): bool
    {
        if ($user->member && $user->member->id === $case->member_id) {
            return false;
        }

        return $user->can('welfare.review_approve');
    }

    public function disburse(User $user, WelfareCase $case): bool
    {
        if ($user->member && $user->member->id === $case->member_id) {
            return false;
        }

        // Enforce separation of duties: approving officer cannot also disburse unless super_admin
        if ($case->approved_by === $user->id && ! $user->hasRole('super_admin')) {
            return false;
        }

        return $user->can('welfare.authorize_disbursement');
    }
}
