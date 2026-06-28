<?php

namespace App\Console\Commands;

use App\Jobs\ProcessAnalytics;
use Illuminate\Console\Command;

class ProcessAnalyticsCommand extends Command
{
    protected $signature = 'analytics:process {type=daily} {--date= : Specific date (YYYY-MM-DD)}';
    protected $description = 'Process analytics data (daily, weekly, monthly)';

    public function handle(): void
    {
        $type = $this->argument('type');
        $date = $this->option('date');

        $this->info("Dispatching {$type} analytics job...");
        ProcessAnalytics::dispatch($type, $date);
        $this->info("Analytics job dispatched successfully.");
    }
}
