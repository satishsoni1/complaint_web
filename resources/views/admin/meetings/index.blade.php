@extends('layouts.admin')
@section('title', 'CEO Meeting Slots')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Add Single Slot</h6>
                <form method="POST" action="{{ route('admin.meetings.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Date</label>
                        <input type="date" name="date" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small">Start Time</label>
                            <input type="time" name="start_time" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">End Time</label>
                            <input type="time" name="end_time" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Add Slot</button>
                </form>
                <hr>
                <h6 class="fw-semibold mb-3">Batch Generate Slots</h6>
                <form method="POST" action="{{ route('admin.meetings.store') }}">
                    @csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">From</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">To</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Daily Start</label>
                            <input type="time" name="daily_start" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Daily End</label>
                            <input type="time" name="daily_end" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Slot Interval (minutes)</label>
                        <input type="number" name="interval_minutes" class="form-control form-control-sm" value="30" min="5" max="240" required>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Generate Slots</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-body p-0">
                <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
                    <h6 class="mb-0 fw-semibold">Upcoming Slots</h6>
                    <a href="{{ route('admin.meetings.bookings') }}" class="btn btn-sm btn-outline-secondary">View All Bookings</a>
                </div>
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Time</th><th>Status</th><th>Booked By</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($slots as $slot)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($slot->date)->format('d M Y') }}</td>
                            <td>{{ $slot->start_time }} - {{ $slot->end_time }}</td>
                            <td><span class="badge bg-{{ match($slot->status) { 'open' => 'success', 'booked' => 'primary', default => 'secondary' } }}">{{ ucfirst($slot->status) }}</span></td>
                            <td>{{ $slot->bookings->first()?->user?->name ?? '—' }}</td>
                            <td>
                                @if($slot->status === 'open')
                                <form method="POST" action="{{ route('admin.meetings.destroy', $slot->id) }}" class="d-inline" onsubmit="return confirm('Remove this slot?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">No upcoming slots</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-3">{{ $slots->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
