@extends('layouts.admin')
@section('title', 'Ward Stats')

@section('content')
<div class="row g-3">
    @foreach([['Total', $overview['total'], 'clipboard2-check', '#2196F3'], ['Pending', $overview['pending'], 'hourglass-split', '#FF9800'], ['In Progress', $overview['in_progress'], 'gear', '#9C27B0'], ['Resolved', $overview['resolved'], 'check-circle', '#4CAF50'], ['Overdue', $overview['overdue'], 'exclamation-triangle', '#F44336']] as [$label, $val, $icon, $color])
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="icon" style="background:{{ $color }}20;color:{{ $color }}"><i class="bi bi-{{ $icon }}"></i></div>
                <div>
                    <div class="fs-2 fw-bold">{{ number_format($val) }}</div>
                    <div class="text-muted small">{{ $label }}</div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
