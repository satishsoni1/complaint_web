@extends('layouts.admin')
@section('title', 'Employee Profile')

@section('content')
<div class="row g-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:80px;height:80px;background:#e3f2fd;color:#1565c0;font-size:32px">
                    {{ strtoupper(substr($employee->user?->name ?? 'E', 0, 1)) }}
                </div>
                <h5 class="fw-bold">{{ $employee->user?->name }}</h5>
                <p class="text-muted">{{ $employee->designation }}</p>
                <p class="text-muted small">{{ $employee->division?->name }}</p>
                <code class="d-block mb-3">{{ $employee->employee_code }}</code>
                <div class="row g-2">
                    <div class="col-6"><div class="fw-bold">{{ $employee->pending_complaints_count }}</div><div class="small text-muted">Active</div></div>
                    <div class="col-6"><div class="fw-bold">{{ $employee->resolved_complaints_count }}</div><div class="small text-muted">Resolved</div></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Assigned Complaints</h6>
                <table class="table table-hover small">
                    <thead class="table-light">
                        <tr><th>No</th><th>Category</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        @forelse($employee->assignedComplaints->take(15) as $c)
                        <tr>
                            <td><a href="{{ route('admin.complaints.show', $c->id) }}">{{ $c->complaint_no }}</a></td>
                            <td>{{ $c->category?->name }}</td>
                            <td><span class="badge badge-{{ $c->status }}">{{ ucfirst(str_replace('_',' ',$c->status)) }}</span></td>
                            <td>{{ $c->created_at->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted">No complaints assigned</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
