<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CeoMeetingBooking;
use App\Models\CeoMeetingSlot;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MeetingSlotAdminController extends Controller
{
    public function index(Request $request)
    {
        $slots = CeoMeetingSlot::with(['bookings' => fn ($q) => $q->where('status', 'confirmed')->with('user')])
            ->where('date', '>=', today())
            ->orderBy('date')->orderBy('start_time')
            ->paginate(30)->withQueryString();

        return view('admin.meetings.index', compact('slots'));
    }

    public function store(Request $request)
    {
        // Batch generation mode
        if ($request->filled('date_from') && $request->filled('date_to') && $request->filled('interval_minutes')) {
            $request->validate([
                'date_from' => 'required|date',
                'date_to' => 'required|date|after_or_equal:date_from',
                'interval_minutes' => 'required|integer|min:5|max:240',
                'daily_start' => 'required|date_format:H:i',
                'daily_end' => 'required|date_format:H:i|after:daily_start',
            ]);

            $created = 0;
            $skipped = 0;
            $date = Carbon::parse($request->date_from);
            $endDate = Carbon::parse($request->date_to);

            while ($date->lte($endDate)) {
                $slotStart = Carbon::parse($date->toDateString().' '.$request->daily_start);
                $slotEnd = Carbon::parse($date->toDateString().' '.$request->daily_end);

                while ($slotStart->copy()->addMinutes($request->interval_minutes)->lte($slotEnd)) {
                    $slotFinish = $slotStart->copy()->addMinutes($request->interval_minutes);

                    $exists = CeoMeetingSlot::where('date', $date->toDateString())
                        ->where('start_time', $slotStart->format('H:i:s'))
                        ->exists();

                    if ($exists) {
                        $skipped++;
                    } else {
                        CeoMeetingSlot::create([
                            'created_by' => auth()->id(),
                            'date' => $date->toDateString(),
                            'start_time' => $slotStart->format('H:i:s'),
                            'end_time' => $slotFinish->format('H:i:s'),
                            'status' => 'open',
                        ]);
                        $created++;
                    }

                    $slotStart->addMinutes($request->interval_minutes);
                }

                $date->addDay();
            }

            AuditLog::record('meeting_slots_batch_created', null, [], ['created' => $created, 'skipped' => $skipped]);

            return back()->with('success', "Generated {$created} meeting slots ({$skipped} skipped as duplicates).");
        }

        // Single slot mode
        $request->validate([
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $exists = CeoMeetingSlot::where('date', $request->date)->where('start_time', $request->start_time)->exists();
        if ($exists) {
            return back()->with('error', 'A slot already exists for this date and start time');
        }

        $slot = CeoMeetingSlot::create([
            'created_by' => auth()->id(),
            'date' => $request->date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'status' => 'open',
        ]);

        AuditLog::record('meeting_slot_created', $slot, [], $slot->toArray());

        return back()->with('success', 'Meeting slot created successfully');
    }

    public function destroy(int $id)
    {
        $slot = CeoMeetingSlot::findOrFail($id);

        if ($slot->status !== 'open') {
            return back()->with('error', 'Only open slots can be removed');
        }

        AuditLog::record('meeting_slot_deleted', $slot, $slot->toArray());
        $slot->delete();

        return back()->with('success', 'Meeting slot removed');
    }

    public function bookings(Request $request)
    {
        $query = CeoMeetingBooking::with(['slot', 'user', 'complaint'])->latest();

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->date_from) {
            $query->whereHas('slot', fn ($q) => $q->where('date', '>=', $request->date_from));
        }
        if ($request->date_to) {
            $query->whereHas('slot', fn ($q) => $q->where('date', '<=', $request->date_to));
        }

        $bookings = $query->paginate(30)->withQueryString();

        return view('admin.meetings.bookings', compact('bookings'));
    }
}
