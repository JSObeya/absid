<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return $user->id === $application->user_id || $user->can('applications.view_all');
    }

    public function editForm(User $user, Application $application): bool
    {
        return $user->id === $application->user_id && $application->status->isEditableByApplicant();
    }

    public function issueForm(User $user, Application $application): bool
    {
        return $user->can('applications.issue_form');
    }

    public function screen(User $user, Application $application): bool
    {
        return $user->can('applications.screen') && $user->id !== $application->user_id;
    }

    public function endorse(User $user, Application $application): bool
    {
        return $user->id !== $application->user_id && $user->canEndorseApplications();
    }

    public function recordCouncilDecision(User $user, Application $application): bool
    {
        return $user->can('applications.record_council_decision') && $user->id !== $application->user_id;
    }

    public function recordHonoraryConferral(User $user, Application $application): bool
    {
        return $user->can('applications.record_honorary_conferral') && $user->id !== $application->user_id;
    }
}
