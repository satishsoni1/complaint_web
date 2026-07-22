<?php

namespace App\Services;

use App\Jobs\SendPushNotification;
use App\Models\AppNotification;
use App\Models\CeoMeetingBooking;
use App\Models\Complaint;
use App\Models\Setting;
use App\Models\User;

class NotificationService
{
    public function sendComplaintRegistered(Complaint $complaint): void
    {
        $notif = AppNotification::create([
            'user_id' => $complaint->user_id,
            'title' => "Complaint {$complaint->complaint_no} Registered",
            'title_mr' => "तक्रार {$complaint->complaint_no} नोंदवली",
            'body' => 'Your complaint has been successfully registered and is being processed.',
            'body_mr' => 'आपली तक्रार यशस्वीरित्या नोंदवली गेली आहे आणि प्रक्रिया सुरू आहे.',
            'type' => 'complaint_registered',
            'data' => ['complaint_id' => $complaint->id, 'complaint_no' => $complaint->complaint_no],
        ]);

        if (Setting::get('push_notifications_enabled', true)) {
            SendPushNotification::dispatch($notif)->onQueue('notifications');
        }
    }

    public function sendStatusUpdate(Complaint $complaint): void
    {
        $statusLabels = [
            'assigned' => ['Complaint Assigned', 'तक्रार सोपवली', 'Your complaint has been assigned to a field worker.', 'आपली तक्रार कर्मचाऱ्याकडे सोपवण्यात आली आहे.'],
            'in_progress' => ['Work In Progress', 'काम प्रगतीत', 'Work on your complaint has started.', 'आपल्या तक्रारीवर काम सुरू झाले आहे.'],
            'resolved' => ['Complaint Resolved', 'तक्रार निकाली काढली', 'Your complaint has been resolved. Please rate our service.', 'आपली तक्रार निकाली काढण्यात आली आहे. कृपया आमच्या सेवेला रेटिंग द्या.'],
            'rejected' => ['Complaint Rejected', 'तक्रार नाकारली', 'Your complaint has been rejected. Reason: '.$complaint->rejection_reason, 'आपली तक्रार नाकारण्यात आली आहे.'],
        ];

        $label = $statusLabels[$complaint->status] ?? null;
        if (! $label) {
            return;
        }

        $notif = AppNotification::create([
            'user_id' => $complaint->user_id,
            'title' => $label[0],
            'title_mr' => $label[1],
            'body' => $label[2],
            'body_mr' => $label[3],
            'type' => 'status_update',
            'data' => [
                'complaint_id' => $complaint->id,
                'complaint_no' => $complaint->complaint_no,
                'status' => $complaint->status,
            ],
        ]);

        if (Setting::get('push_notifications_enabled', true)) {
            SendPushNotification::dispatch($notif)->onQueue('notifications');
        }
    }

    public function sendEscalationNotice(Complaint $complaint, string $escalateToRole): void
    {
        $notif = AppNotification::create([
            'user_id' => $complaint->user_id,
            'title' => "Complaint {$complaint->complaint_no} Escalated",
            'title_mr' => "तक्रार {$complaint->complaint_no} वरिष्ठ स्तरावर पाठवली",
            'body' => 'Your complaint has crossed its resolution deadline and has been escalated to '
                .ucwords(str_replace('_', ' ', $escalateToRole)).' for faster action.',
            'body_mr' => 'आपल्या तक्रारीची मुदत संपली असून ती वरिष्ठ अधिकाऱ्याकडे पाठवण्यात आली आहे.',
            'type' => 'complaint_escalated',
            'data' => [
                'complaint_id' => $complaint->id,
                'complaint_no' => $complaint->complaint_no,
                'escalate_to_role' => $escalateToRole,
            ],
        ]);

        if (Setting::get('push_notifications_enabled', true)) {
            SendPushNotification::dispatch($notif)->onQueue('notifications');
        }
    }

    public function sendMeetingConfirmation(User $user, CeoMeetingBooking $booking): void
    {
        $slot = $booking->slot;
        $notif = AppNotification::create([
            'user_id' => $user->id,
            'title' => 'CEO Meeting Confirmed',
            'title_mr' => 'सीईओ भेट निश्चित',
            'body' => 'Your meeting slot on '.$slot->date->format('d M Y').' at '.$slot->start_time.' has been confirmed.',
            'body_mr' => 'आपली भेट निश्चित करण्यात आली आहे.',
            'type' => 'meeting_confirmed',
            'data' => [
                'booking_id' => $booking->id,
                'slot_id' => $slot->id,
                'date' => $slot->date->toDateString(),
                'start_time' => $slot->start_time,
            ],
        ]);

        if (Setting::get('push_notifications_enabled', true)) {
            SendPushNotification::dispatch($notif)->onQueue('notifications');
        }
    }

    public function broadcastAnnouncement(string $title, string $titleMr, string $body, string $bodyMr): void
    {
        AppNotification::create([
            'user_id' => null,
            'title' => $title,
            'title_mr' => $titleMr,
            'body' => $body,
            'body_mr' => $bodyMr,
            'type' => 'announcement',
            'is_broadcast' => true,
        ]);
    }
}
