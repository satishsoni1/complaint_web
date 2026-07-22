@extends('layouts.admin')
@section('title', 'Chief Officer Dashboard')

@section('content')
<div class="row g-3 mb-4">
    @foreach([['Total Complaints', $total, 'clipboard2-check', '#2196F3'], ['Pending', $pending, 'hourglass-split', '#FF9800'], ['Overdue', $overdue, 'exclamation-triangle', '#F44336'], ['Resolved Today', $resolvedToday, 'check-circle', '#4CAF50']] as [$label, $val, $icon, $color])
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

<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Division-wise Breakdown</h6>
                <canvas id="divisionChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Quick Links</h6>
                <div class="d-grid gap-2">
                    <a href="{{ route('admin.chief-officer.pending') }}" class="btn btn-outline-primary btn-sm">Pending Complaints</a>
                    <a href="{{ route('admin.chief-officer.overdue') }}" class="btn btn-outline-danger btn-sm">Overdue Complaints</a>
                    <a href="{{ route('admin.chief-officer.heatmap') }}" class="btn btn-outline-secondary btn-sm">Complaint Heatmap</a>
                    <a href="{{ route('admin.chief-officer.officer-performance') }}" class="btn btn-outline-secondary btn-sm">Officer Performance</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const divisionLabels = @json($divisionBreakdown->pluck('name'));
const divisionTotal = @json($divisionBreakdown->pluck('total'));
const divisionResolved = @json($divisionBreakdown->pluck('resolved'));

new Chart(document.getElementById('divisionChart'), {
    type: 'bar',
    data: {
        labels: divisionLabels,
        datasets: [
            { label: 'Total', data: divisionTotal, backgroundColor: 'rgba(33,150,243,0.7)', borderRadius: 4 },
            { label: 'Resolved', data: divisionResolved, backgroundColor: 'rgba(76,175,80,0.7)', borderRadius: 4 }
        ]
    },
    options: { plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
});
</script>
@endpush
