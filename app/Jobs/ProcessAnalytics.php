<?php

namespace App\Jobs;

use App\Services\AnalyticsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class ProcessAnalytics implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 600;

    public function __construct(
        private string $type = 'daily',
        private ?string $date = null,
    ) {}

    public function handle(AnalyticsService $service): void
    {
        Log::info("Processing {$this->type} analytics", ['date' => $this->date]);

        try {
            match($this->type) {
                'daily' => $service->processDaily($this->date ? Carbon::parse($this->date) : null),
                'weekly' => $service->processWeekly($this->date ? Carbon::parse($this->date) : null),
                'monthly' => $service->processMonthly(),
                default => null,
            };
            Log::info("Analytics {$this->type} processed successfully");
        } catch (\Exception $e) {
            Log::error("Analytics processing failed: " . $e->getMessage());
            throw $e;
        }
    }
}
