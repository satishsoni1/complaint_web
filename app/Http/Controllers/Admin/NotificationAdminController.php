<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationAdminController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function index()
    {
        $notifications = AppNotification::with('user')->latest()->paginate(25);
        return view('admin.notifications.index', compact('notifications'));
    }

    public function broadcast(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'title_mr' => 'required|string|max:200',
            'body' => 'required|string|max:1000',
            'body_mr' => 'required|string|max:1000',
        ]);

        $this->notificationService->broadcastAnnouncement(
            $request->title,
            $request->title_mr,
            $request->body,
            $request->body_mr,
        );

        return back()->with('success', 'Broadcast notification sent successfully');
    }
}
