@extends('layouts.admin')
@section('title', 'Ward Comparison')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Resolution Rate by Ward</h6>
        <canvas id="wardChart" height="90"></canvas>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Ward No</th><th>Total</th><th>Resolved</th><th>Resolution Rate</th></tr>
                </thead>
                <tbody>
                    @forelse($wards as $w)
                    <tr>
                        <td class="fw-semibold">{{ $w->ward_no }}</td>
                        <td>{{ $w->total }}</td>
                        <td>{{ $w->resolved }}</td>
                        <td>{{ $w->resolution_rate }}%</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-5 text-muted">No ward data available</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const wardLabels = @json($wards->pluck('ward_no'));
const wardRates = @json($wards->pluck('resolution_rate'));

new Chart(document.getElementById('wardChart'), {
    type: 'bar',
    data: {
        labels: wardLabels.map(w => 'Ward ' + w),
        datasets: [{ label: 'Resolution Rate %', data: wardRates, backgroundColor: 'rgba(33,150,243,0.7)', borderRadius: 4 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 } } }
});
</script>
@endpush
