@extends('layouts.admin')
@section('title', 'Top Officers')

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Rank</th><th>Officer</th><th>Division</th><th>Resolved</th><th>Avg Resolution</th></tr>
                </thead>
                <tbody>
                    @forelse($officers as $i => $e)
                    <tr>
                        <td class="fw-bold">
                            @if($i === 0) <i class="bi bi-trophy-fill text-warning"></i> @endif
                            #{{ $i + 1 }}
                        </td>
                        <td class="fw-semibold">{{ $e->user?->name }}</td>
                        <td>{{ $e->division?->name }}</td>
                        <td>{{ $e->resolved_count }}</td>
                        <td>{{ $e->avg_resolution_hours !== null ? $e->avg_resolution_hours . 'h' : '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">No officer data available</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
