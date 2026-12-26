<?php

use App\Services\ContentRevisionService;
use App\Services\ReviewReminderService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Hostinger shared-hosting compatible queue worker via Cron (in-process; no proc_open or Supervisor required)
Schedule::call(fn () => Artisan::call('queue:work', [
    '--stop-when-empty' => true,
    '--max-time' => 45,
    '--tries' => 3,
]))->name('database-queue-worker')->everyMinute()->withoutOverlapping(2);

Schedule::call(fn () => app(ContentRevisionService::class)->publishDue())
    ->name('cms-publish-due')->everyMinute()->withoutOverlapping(5);

Schedule::call(fn () => app(ReviewReminderService::class)->send())
    ->name('technical-review-reminders')->dailyAt('08:00')->timezone('Africa/Lagos')->withoutOverlapping(30);
