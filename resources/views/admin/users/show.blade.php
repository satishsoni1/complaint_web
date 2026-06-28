@extends('layouts.admin')
@section('title', 'Citizen Profile')

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;background:#e3f2fd;color:#1565c0;font-size:32px">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <h5 class="fw-bold">{{ $user->name }}</h5>
                <p class="text-muted">{{ $user->phone }}</p>
                <span class="badge bg-{{ $user->is_active ? 'success' : 'danger' }} mb-3">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="fw-bold fs-4">{{ $user->complaints->count() }}</div>
                        <div class="text-muted small">Total</div>
                    </div>
                    <div class="col-6">
                        <div class="fw-bold fs-4">{{ $user->complaints->where('status', 'resolved')->count() }}</div>
                        <div class="text-muted small">Resolved</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Complaint History</h6>
                <table class="table table-hover small">
                    <thead class="table-light">
                        <tr><th>No</th><th>Division</th><th>Category</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($user->complaints as $c)
                        <tr>
                            <td><a href="{{ route('admin.complaints.show', $c->id) }}">{{ $c->complaint_no }}</a></td>
                            <td>{{ $c->division?->name }}</td>
                            <td>{{ $c->category?->name }}</td>
                            <td><span class="badge badge-{{ $c->status }}">{{ ucfirst(str_replace('_',' ',$c->status)) }}</span></td>
                            <td>{{ $c->created_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted">No complaints</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
