<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automatically generate monthly recurring tuition bills daily at 06:00
Schedule::command('siakad:generate-recurring-bills')->dailyAt('06:00');

// Send automated H-3, H-1, and overdue bill reminders daily at 08:00
Schedule::command('siakad:send-bill-reminders')->dailyAt('08:00');
