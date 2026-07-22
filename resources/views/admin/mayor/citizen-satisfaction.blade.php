@extends('layouts.admin')
@section('title', 'Citizen Satisfaction')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="fs-1 fw-bold text-warning">{{ $avgRating }}</div>
            <div class="text-muted">Average Rating (out of 5)</div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Rating Distribution</h6>
                <canvas id="ratingChart" height="80"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Monthly Satisfaction Trend</h6>
        <canvas id="trendChart" height="90"></canvas>
    </div>
</div>
@endsection

@push('scripts')
<script>
const distLabels = @json($distribution->keys());
const distValues = @json($distribution->values());

new Chart(document.getElementById('ratingChart'), {
    type: 'bar',
    data: {
        labels: distLabels.map(r => r + ' Star'),
        datasets: [{ label: 'Count', data: distValues, backgroundColor: 'rgba(255,193,7,0.7)', borderRadius: 4 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

const trendLabels = @json($trend->pluck('month'));
const trendRatings = @json($trend->pluck('avg_rating'));

new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [{ label: 'Avg Rating', data: trendRatings, borderColor: '#4CAF50', backgroundColor: 'rgba(76,175,80,0.1)', fill: true, tension: 0.4 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 5 } } }
});
</script>
@endpush
