@extends('layouts.admin')
@section('title', 'Officer Performance')

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Officer</th><th>Division</th><th>Designation</th><th>Assigned</th><th>Resolved</th><th>Avg Resolution</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $e)
                    <tr>
                        <td class="fw-semibold">{{ $e->user?->name }}</td>
                        <td>{{ $e->division?->name }}</td>
                        <td class="small">{{ $e->designation }}</td>
                        <td>{{ $e->assigned_count }}</td>
                        <td>{{ $e->resolved_count }}</td>
                        <td>{{ $e->avg_resolution_hours !== null ? $e->avg_resolution_hours . 'h' : '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No employee data</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
