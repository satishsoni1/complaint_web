@extends('layouts.admin')
@section('title', 'Analytics')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <form method="GET" class="d-flex gap-2">
            <select name="division_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Divisions</option>
                @foreach($divisions as $d)
                    <option value="{{ $d->id }}" @selected($divisionId == $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <a href="{{ route('admin.analytics.process') }}" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh Analytics
    </a>
</div>

<!-- Overview Stats -->
<div class="row g-3 mb-4">
    @foreach([['Total', $overview['total'], 'clipboard2-check', '#2196F3'], ['Pending', $overview['pending'], 'hourglass-split', '#FF9800'], ['In Progress', $overview['in_progress'], 'gear', '#9C27B0'], ['Resolved', $overview['resolved'], 'check-circle', '#4CAF50']] as [$label, $val, $icon, $color])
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
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="fs-1 fw-bold text-primary">{{ $overview['this_month'] }}</div>
            <div class="text-muted">This Month</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="fs-1 fw-bold text-success">{{ $overview['avg_resolution'] }}h</div>
            <div class="text-muted">Avg Resolution Time</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="fs-1 fw-bold text-info">
                {{ $overview['total'] > 0 ? round(($overview['resolved'] / $overview['total']) * 100, 1) : 0 }}%
            </div>
            <div class="text-muted">Resolution Rate</div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Daily Complaints (Last 30 Days)</h6>
                <canvas id="dailyChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Monthly Resolution Rate (%)</h6>
                <canvas id="monthlyChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const dailyLabels = @json($dailyData->pluck('date')->map(fn($d) => \Carbon\Carbon::parse($d)->format('d M')));
const dailyTotal = @json($dailyData->pluck('total_complaints'));
const dailyResolved = @json($dailyData->pluck('resolved'));

new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: dailyLabels,
        datasets: [
            { label: 'Total', data: dailyTotal, backgroundColor: 'rgba(33,150,243,0.7)', borderRadius: 4 },
            { label: 'Resolved', data: dailyResolved, backgroundColor: 'rgba(76,175,80,0.7)', borderRadius: 4 }
        ]
    },
    options: { plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
});

const monthlyLabels = @json($monthlyLabels);
const monthlyRates = @json($monthlyData->pluck('resolution_rate'));

new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: {
        labels: monthlyLabels,
        datasets: [{
            label: 'Resolution Rate %',
            data: monthlyRates,
            borderColor: '#4CAF50',
            backgroundColor: 'rgba(76,175,80,0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
});
</script>
@endpush
