<?php

namespace App\Jobs;

use App\Models\ComplaintAttachment;
use App\Services\GroqService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AnalyzeAttachmentPhoto implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(private ComplaintAttachment $attachment) {}

    public function handle(GroqService $groq): void
    {
        try {
            $result = $groq->detectFakePhoto($this->attachment->file_path);

            $this->attachment->update([
                'ai_verdict' => $result['verdict'] ?? 'pending',
                'ai_confidence' => $result['confidence'] ?? null,
                'ai_raw_response' => $result,
            ]);
        } catch (\Throwable $e) {
            Log::error('AnalyzeAttachmentPhoto job failed: '.$e->getMessage(), [
                'attachment_id' => $this->attachment->id,
            ]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AnalyzeAttachmentPhoto job permanently failed: '.$e->getMessage(), [
            'attachment_id' => $this->attachment->id,
        ]);
    }
}
