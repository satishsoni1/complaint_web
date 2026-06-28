@extends('layouts.admin')
@section('title', 'Reports')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Generate New Report</h6>
                <form method="POST" action="{{ route('admin.reports.generate') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Report Type</label>
                        <select name="type" class="form-select form-select-sm" required>
                            <option value="complaints">Complaints Report</option>
                            <option value="daily">Daily Report</option>
                            <option value="weekly">Weekly Report</option>
                            <option value="monthly">Monthly Report</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">From</label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="{{ now()->subMonth()->toDateString() }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">To</label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Format</label>
                        <select name="format" class="form-select form-select-sm">
                            <option value="pdf">PDF</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-file-earmark-arrow-down me-1"></i>Generate Report
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-body p-0">
                <div class="p-3 border-bottom fw-semibold">Generated Reports</div>
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr><th>Title</th><th>Type</th><th>Format</th><th>Status</th><th>Date</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse($reports as $report)
                        <tr>
                            <td>{{ Str::limit($report->title, 30) }}</td>
                            <td><span class="badge bg-info text-dark">{{ $report->type }}</span></td>
                            <td class="text-uppercase">{{ $report->format }}</td>
                            <td>
                                <span class="badge bg-{{ match($report->status) { 'completed' => 'success', 'failed' => 'danger', 'processing' => 'warning', default => 'secondary' } }}">
                                    {{ ucfirst($report->status) }}
                                </span>
                            </td>
                            <td>{{ $report->created_at->format('d M Y') }}</td>
                            <td>
                                @if($report->status === 'completed')
                                    <a href="{{ route('admin.reports.download', $report->id) }}" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-download"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No reports yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="p-2">{{ $reports->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
