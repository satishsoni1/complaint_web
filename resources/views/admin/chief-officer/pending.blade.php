@extends('layouts.admin')
@section('title', 'Pending Complaints')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="division_id" class="form-select form-select-sm">
                    <option value="">All Divisions</option>
                    @foreach($divisions as $d)
                        <option value="{{ $d->id }}" @selected(request('division_id') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="ward_no" class="form-control form-control-sm" placeholder="Ward No" value="{{ request('ward_no') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
            <h6 class="mb-0 fw-semibold">{{ $complaints->total() }} Pending Complaints</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Complaint No</th><th>Citizen</th><th>Division</th><th>Ward</th><th>Priority</th><th>Date</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($complaints as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->complaint_no }}</td>
                        <td>{{ $c->user?->name ?? 'Anonymous' }}</td>
                        <td><span class="badge" style="background:{{ $c->division?->color }}20;color:{{ $c->division?->color }}">{{ $c->division?->name }}</span></td>
                        <td>{{ $c->ward_no ?? '—' }}</td>
                        <td><span class="badge bg-{{ match($c->priority) { 'critical' => 'danger', 'high' => 'warning', 'medium' => 'info', default => 'secondary' } }}">{{ ucfirst($c->priority) }}</span></td>
                        <td class="small">{{ $c->created_at->format('d M Y') }}</td>
                        <td>
                            <a href="{{ route('admin.complaints.show', $c->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#escalate-{{ $c->id }}"><i class="bi bi-arrow-up-circle"></i></button>
                        </td>
                    </tr>
                    <div class="modal fade" id="escalate-{{ $c->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('admin.chief-officer.escalate', $c->id) }}">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title">Escalate {{ $c->complaint_no }}</h6></div>
                                    <div class="modal-body">
                                        <label class="form-label small">Bump Priority</label>
                                        <select name="priority" class="form-select form-select-sm mb-2">
                                            <option value="">Keep current</option>
                                            @foreach(['low','medium','high','critical'] as $p)<option value="{{ $p }}">{{ ucfirst($p) }}</option>@endforeach
                                        </select>
                                        <label class="form-label small">Note</label>
                                        <textarea name="note" class="form-control form-control-sm" rows="2"></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-warning btn-sm">Escalate</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">No pending complaints</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
