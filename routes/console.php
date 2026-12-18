<?php

use Illuminate\Support\Facades\Schedule;

// Hostinger shared-hosting compatible queue worker via Cron (no Supervisor required)
Schedule::command('queue:work --stop-when-empty --max-time=45 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(2);
