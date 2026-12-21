<?php

use App\Services\ContentRevisionService;
use App\Services\ReviewReminderService;
use Illuminate\Support\Facades\Schedule;

// Hostinger shared-hosting compatible queue worker via Cron (no Supervisor required)
Schedule::command('queue:work --stop-when-empty --max-time=45 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(2);

Schedule::call(fn () => app(ContentRevisionService::class)->publishDue())
    ->name('cms-publish-due')->everyMinute()->withoutOverlapping(5);

Schedule::call(fn () => app(ReviewReminderService::class)->send())
    ->name('technical-review-reminders')->dailyAt('08:00')->timezone('Africa/Lagos')->withoutOverlapping(30);
