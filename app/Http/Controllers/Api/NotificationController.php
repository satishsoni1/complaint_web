<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min($request->get('per_page', 20), 50);

        $notifications = AppNotification::forUser($user->id)
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $notifications->map(fn($n) => $this->notifResponse($n)),
            'unread_count' => AppNotification::forUser($user->id)->unread()->count(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $notification = AppNotification::where('id', $id)
            ->where(function ($q) use ($request) {
                $q->where('user_id', $request->user()->id)->orWhere('is_broadcast', true);
            })->firstOrFail();

        $notification->markAsRead();

        return response()->json(['success' => true, 'message' => 'Marked as read']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        AppNotification::forUser($request->user()->id)
            ->unread()
            ->update(['read_at' => now()]);

        return response()->json(['success' => true, 'message' => 'All notifications marked as read']);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = AppNotification::forUser($request->user()->id)->unread()->count();
        return response()->json(['success' => true, 'count' => $count]);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $request->validate([
            'device_token' => 'required|string',
            'platform' => 'required|in:android,ios,web',
            'app_version' => 'sometimes|string',
            'device_model' => 'sometimes|string',
        ]);

        Device::updateOrCreate(
            ['device_token' => $request->device_token],
            [
                'user_id' => $request->user()->id,
                'platform' => $request->platform,
                'app_version' => $request->app_version,
                'device_model' => $request->device_model,
                'is_active' => true,
                'last_seen_at' => now(),
            ]
        );

        return response()->json(['success' => true, 'message' => 'Device registered successfully']);
    }

    private function notifResponse(AppNotification $n): array
    {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'title_mr' => $n->title_mr,
            'body' => $n->body,
            'body_mr' => $n->body_mr,
            'type' => $n->type,
            'data' => $n->data,
            'is_broadcast' => $n->is_broadcast,
            'is_read' => !is_null($n->read_at),
            'read_at' => $n->read_at,
            'created_at' => $n->created_at,
        ];
    }
}
