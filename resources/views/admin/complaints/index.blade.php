@extends('layouts.admin')
@section('title', 'Complaints Management')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search complaint, location..." value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="division_id" class="form-select form-select-sm">
                    <option value="">All Divisions</option>
                    @foreach($divisions as $d)
                        <option value="{{ $d->id }}" @selected(request('division_id') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="d-flex justify-content-between align-items-center p-3 border-bottom">
            <h6 class="mb-0 fw-semibold">{{ $complaints->total() }} Complaints</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Complaint No</th>
                        <th>Citizen</th>
                        <th>Division</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($complaints as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->complaint_no }}</td>
                        <td>
                            <div>{{ $c->user?->name ?? 'Anonymous' }}</div>
                            <small class="text-muted">{{ $c->user?->phone }}</small>
                        </td>
                        <td><span class="badge" style="background:{{ $c->division?->color }}20;color:{{ $c->division?->color }}">{{ $c->division?->name }}</span></td>
                        <td class="small">{{ $c->category?->name }}</td>
                        <td class="small text-muted">{{ Str::limit($c->location, 25) }}</td>
                        <td>
                            <span class="badge bg-{{ match($c->priority) { 'critical' => 'danger', 'high' => 'warning', 'medium' => 'info', default => 'secondary' } }}">
                                {{ ucfirst($c->priority) }}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-{{ $c->status }}">
                                {{ ucfirst(str_replace('_', ' ', $c->status)) }}
                            </span>
                            @if($c->is_overdue)
                                <span class="badge bg-danger ms-1">Overdue</span>
                            @endif
                        </td>
                        <td class="small">{{ $c->created_at->format('d M Y') }}</td>
                        <td>
                            <a href="{{ route('admin.complaints.show', $c->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            No complaints found
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">
            {{ $complaints->links() }}
        </div>
    </div>
</div>
@endsection
