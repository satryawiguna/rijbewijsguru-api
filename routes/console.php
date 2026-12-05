<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule exam reminders to run daily at 9:00 AM
Schedule::command('exam:send-reminders')->dailyAt('09:00');

// Schedule student progress updates to run daily at 8:00 AM
// The command handles checking if today is Monday (weekly) or 1st of month (monthly)
Schedule::command('partner:send-progress-updates')->dailyAt('08:00');

// Schedule invitation reminders daily at 9:00 AM
// Sends a reminder to students whose invitation is 7 days old (23 days left on 30-day invitation)
// Also notifies the partner that the student has been reminded
Schedule::command('invitation:send-reminders')->dailyAt('09:00');
