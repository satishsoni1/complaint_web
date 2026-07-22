@extends('layouts.admin')
@section('title', 'Monitor Staff — ' . $division->name)

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Employee</th><th>Designation</th><th>Pending</th><th>Resolved</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse($employees as $e)
                    <tr>
                        <td class="fw-semibold">{{ $e->user?->name }}</td>
                        <td class="small">{{ $e->designation }}</td>
                        <td>{{ $e->pending_complaints_count }}</td>
                        <td>{{ $e->resolved_complaints_count }}</td>
                        <td><span class="badge bg-{{ $e->is_active ? 'success' : 'secondary' }}">{{ $e->is_active ? 'Active' : 'Inactive' }}</span></td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">No employees in this department</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
