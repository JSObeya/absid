<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\TechnicalResource;
use App\Models\User;
use App\Notifications\TechnicalReviewReminder;

class ReviewReminderService
{
    public function send(): void
    {
        $today = now('Africa/Lagos')->startOfDay();
        $lead = max(0, (int) SystemSetting::getValue('review_lead_days', 0));
        TechnicalResource::released()->where('next_review', '<=', $today->copy()->addDays($lead)->toDateString())
            ->eachById(function ($item) use ($today) {
                $overdue = $item->next_review < $today->toDateString();
                if ($item->reminded_at && (! $overdue || $item->reminded_at > $item->next_review)) {
                    return;
                }
                $reviewer = User::where('is_active', true)->find($item->assigned_to ?: $item->reviewed_by);
                if (! $reviewer?->can('resources.approve_safety')) {
                    return;
                }
                $reviewer->notify(new TechnicalReviewReminder(
                    $overdue ? 'Technical review overdue' : 'Technical review due',
                    $item->title.' · '.$item->next_review, 'Review resource',
                    route('admin.resources.review', $item), 'technical'
                ));
                TechnicalResource::whereKey($item->id)->where('version', $item->version)
                    ->where('next_review', $item->next_review)->update(['reminded_at' => $today->toDateString()]);
            });
    }
}
