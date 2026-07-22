@extends('layouts.admin')
@section('title', 'Meeting Bookings')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    @foreach(['confirmed','cancelled','completed'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Citizen</th><th>Date</th><th>Time</th><th>Purpose</th><th>Related Complaint</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse($bookings as $b)
                    <tr>
                        <td class="fw-semibold">{{ $b->user?->name }}</td>
                        <td>{{ \Carbon\Carbon::parse($b->slot->date)->format('d M Y') }}</td>
                        <td>{{ $b->slot->start_time }} - {{ $b->slot->end_time }}</td>
                        <td class="small">{{ Str::limit($b->purpose, 40) }}</td>
                        <td class="small">{{ $b->complaint?->complaint_no ?? '—' }}</td>
                        <td><span class="badge bg-{{ match($b->status) { 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'secondary', default => 'secondary' } }}">{{ ucfirst($b->status) }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No bookings found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $bookings->links() }}</div>
    </div>
</div>
@endsection
