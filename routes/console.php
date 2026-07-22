<?php

use App\Jobs\EscalateOverdueComplaints;
use App\Jobs\ProcessAnalytics;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduled analytics jobs
Schedule::job(new ProcessAnalytics('daily'))->dailyAt('01:00')->name('analytics-daily');
Schedule::job(new ProcessAnalytics('weekly'))->weeklyOn(1, '02:00')->name('analytics-weekly');
Schedule::job(new ProcessAnalytics('monthly'))->monthlyOn(1, '03:00')->name('analytics-monthly');

// Clean up expired reports
Schedule::command('model:prune')->daily();

// Escalate overdue complaints per SLA rules
Schedule::job(new EscalateOverdueComplaints)->everyThirtyMinutes()->name('escalate-overdue');
