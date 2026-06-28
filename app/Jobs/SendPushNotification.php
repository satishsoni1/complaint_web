<?php

namespace App\Jobs;

use App\Models\AppNotification;
use App\Models\Device;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(private AppNotification $notification) {}

    public function handle(): void
    {
        $deviceQuery = Device::active();

        if ($this->notification->is_broadcast) {
            $devices = $deviceQuery->get();
        } elseif ($this->notification->user_id) {
            $devices = $deviceQuery->where('user_id', $this->notification->user_id)->get();
        } else {
            return;
        }

        if ($devices->isEmpty()) {
            $this->notification->update(['is_sent' => true, 'sent_at' => now()]);
            return;
        }

        $tokens = $devices->pluck('device_token')->toArray();
        $this->sendFcm($tokens);

        $this->notification->update(['is_sent' => true, 'sent_at' => now()]);
    }

    private function sendFcm(array $tokens): void
    {
        // Firebase FCM v1 API
        $serverKey = config('services.firebase.server_key');
        if (!$serverKey) {
            Log::info('FCM: No server key configured, skipping push notification');
            return;
        }

        try {
            $chunks = array_chunk($tokens, 500);
            foreach ($chunks as $chunk) {
                Http::withToken($serverKey)
                    ->post('https://fcm.googleapis.com/fcm/send', [
                        'registration_ids' => $chunk,
                        'notification' => [
                            'title' => $this->notification->title,
                            'body' => $this->notification->body,
                            'sound' => 'default',
                        ],
                        'data' => array_merge($this->notification->data ?? [], [
                            'notification_id' => $this->notification->id,
                            'type' => $this->notification->type,
                        ]),
                        'priority' => 'high',
                    ]);
            }
        } catch (\Exception $e) {
            Log::error('FCM push failed: ' . $e->getMessage());
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Push notification job failed: ' . $e->getMessage(), [
            'notification_id' => $this->notification->id,
        ]);
    }
}
