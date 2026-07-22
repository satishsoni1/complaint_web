@extends('layouts.admin')
@section('title', 'City Dashboard')

@section('content')
<div class="row g-3 mb-4">
    @foreach([['Total', $overview['total'], 'clipboard2-check', '#2196F3'], ['Pending', $overview['pending'], 'hourglass-split', '#FF9800'], ['In Progress', $overview['in_progress'], 'gear', '#9C27B0'], ['Resolved', $overview['resolved'], 'check-circle', '#4CAF50'], ['Closed', $overview['closed'], 'archive', '#607D8B']] as [$label, $val, $icon, $color])
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="icon mx-auto mb-2" style="background:{{ $color }}20;color:{{ $color }}"><i class="bi bi-{{ $icon }}"></i></div>
            <div class="fs-4 fw-bold">{{ number_format($val) }}</div>
            <div class="text-muted small">{{ $label }}</div>
        </div>
    </div>
    @endforeach
    <div class="col-md-2">
        <div class="stat-card text-center">
            <div class="icon mx-auto mb-2" style="background:#FFC10720;color:#FFC107"><i class="bi bi-star-fill"></i></div>
            <div class="fs-4 fw-bold">{{ $overview['avg_rating'] }}</div>
            <div class="text-muted small">Avg Rating</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Complaints by Division</h6>
        <table class="table table-sm">
            <thead class="table-light"><tr><th>Division</th><th class="text-end">Complaints</th></tr></thead>
            <tbody>
                @foreach($divisions as $d)
                <tr><td>{{ $d->name }}</td><td class="text-end fw-semibold">{{ $d->complaints_count }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
