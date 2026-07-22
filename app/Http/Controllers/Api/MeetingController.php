<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CeoMeetingBooking;
use App\Models\CeoMeetingSlot;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MeetingController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function slots(Request $request): JsonResponse
    {
        $slots = CeoMeetingSlot::where('status', 'open')
            ->where('date', '>=', today())
            ->orderBy('date')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $slots,
        ]);
    }

    public function book(Request $request, int $slotId): JsonResponse
    {
        $request->validate([
            'purpose' => 'required|string',
            'complaint_id' => 'sometimes|nullable|exists:complaints,id',
        ]);

        $user = $request->user();

        $result = DB::transaction(function () use ($request, $slotId, $user) {
            $slot = CeoMeetingSlot::where('id', $slotId)->lockForUpdate()->first();

            if (! $slot) {
                return ['error' => 'Meeting slot not found', 'code' => 404];
            }

            if ($slot->status !== 'open') {
                return ['error' => 'This meeting slot is no longer available', 'code' => 422];
            }

            $booking = CeoMeetingBooking::create([
                'slot_id' => $slot->id,
                'user_id' => $user->id,
                'complaint_id' => $request->complaint_id,
                'purpose' => $request->purpose,
                'status' => 'confirmed',
            ]);

            $slot->update(['status' => 'booked']);

            return ['booking' => $booking->load('slot')];
        });

        if (isset($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], $result['code']);
        }

        $booking = $result['booking'];

        $this->notificationService->sendMeetingConfirmation($user, $booking);
        AuditLog::record('meeting_booked', $booking, [], ['slot_id' => $booking->slot_id, 'purpose' => $booking->purpose]);

        return response()->json([
            'success' => true,
            'message' => 'Meeting slot booked successfully',
            'data' => $booking,
        ], 201);
    }

    public function myBookings(Request $request): JsonResponse
    {
        $bookings = CeoMeetingBooking::with('slot')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $bookings,
        ]);
    }

    public function cancelBooking(Request $request, int $bookingId): JsonResponse
    {
        $booking = CeoMeetingBooking::with('slot')
            ->where('id', $bookingId)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($booking->status !== 'confirmed') {
            return response()->json(['success' => false, 'message' => 'This booking cannot be cancelled'], 422);
        }

        DB::transaction(function () use ($booking) {
            $booking->update(['status' => 'cancelled']);
            $booking->slot->update(['status' => 'open']);
        });

        AuditLog::record('meeting_cancelled', $booking);

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully',
        ]);
    }
}
