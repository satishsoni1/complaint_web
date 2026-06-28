@extends('layouts.admin')
@section('title', 'Dashboard')

@section('content')
<!-- Stats Overview -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="icon" style="background:#e3f2fd;color:#1565c0">
                    <i class="bi bi-clipboard2-check"></i>
                </div>
                <div>
                    <div class="fs-2 fw-bold">{{ number_format($stats['total_complaints']) }}</div>
                    <div class="text-muted small">Total Complaints</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="icon" style="background:#fff3e0;color:#e65100">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <div class="fs-2 fw-bold">{{ number_format($stats['pending']) }}</div>
                    <div class="text-muted small">Pending</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="icon" style="background:#e8f5e9;color:#2e7d32">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div>
                    <div class="fs-2 fw-bold">{{ number_format($stats['resolved']) }}</div>
                    <div class="text-muted small">Resolved</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="icon" style="background:#f3e5f5;color:#6a1b9a">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <div class="fs-2 fw-bold">{{ number_format($stats['total_users']) }}</div>
                    <div class="text-muted small">Citizens</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h6 class="card-title fw-semibold">Complaints Trend (Last 7 Days)</h6>
                <canvas id="trendChart" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h6 class="card-title fw-semibold">Status Distribution</h6>
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Division Stats + Recent Complaints -->
<div class="row g-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <h6 class="card-title fw-semibold">Complaints by Division</h6>
                @foreach($divisionStats as $div)
                <div class="d-flex align-items-center mb-2">
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between small fw-semibold">
                            <span>{{ $div->name }}</span>
                            <span>{{ $div->complaints_count }}</span>
                        </div>
                        <div class="progress mt-1" style="height:6px">
                            <div class="progress-bar" style="width:{{ $div->complaints_count > 0 ? ($div->resolved_count / $div->complaints_count * 100) : 0 }}%;background:{{ $div->color }}"></div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="card-title mb-0 fw-semibold">Recent Complaints</h6>
                    <a href="{{ route('admin.complaints.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle small">
                        <thead>
                            <tr>
                                <th>Complaint No</th>
                                <th>Division</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentComplaints as $c)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.complaints.show', $c->id) }}" class="fw-semibold text-decoration-none">
                                        {{ $c->complaint_no }}
                                    </a>
                                </td>
                                <td>{{ $c->division?->name }}</td>
                                <td>
                                    <span class="badge badge-{{ $c->status }} px-2 py-1">
                                        {{ ucfirst(str_replace('_', ' ', $c->status)) }}
                                    </span>
                                </td>
                                <td>{{ $c->created_at->format('d M') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const trendLabels = @json(array_column($trendData, 'day'));
const trendTotal = @json(array_column($trendData, 'total'));
const trendResolved = @json(array_column($trendData, 'resolved'));

new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [
            { label: 'Total', data: trendTotal, borderColor: '#2196F3', backgroundColor: 'rgba(33,150,243,0.1)', fill: true, tension: 0.4 },
            { label: 'Resolved', data: trendResolved, borderColor: '#4CAF50', backgroundColor: 'rgba(76,175,80,0.1)', fill: true, tension: 0.4 }
        ]
    },
    options: { plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
});

new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'In Progress', 'Resolved'],
        datasets: [{
            data: [{{ $stats['pending'] }}, {{ $stats['in_progress'] }}, {{ $stats['resolved'] }}],
            backgroundColor: ['#FF9800', '#9C27B0', '#4CAF50']
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});
</script>
@endpush
