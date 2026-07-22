@extends('layouts.admin')
@section('title', 'Overdue Complaints')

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
            <h6 class="mb-0 fw-semibold text-danger">{{ $complaints->total() }} Overdue Complaints</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Complaint No</th><th>Division</th><th>Assigned To</th><th>Due At</th><th>Status</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($complaints as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->complaint_no }}</td>
                        <td><span class="badge" style="background:{{ $c->division?->color }}20;color:{{ $c->division?->color }}">{{ $c->division?->name }}</span></td>
                        <td>{{ $c->assignedEmployee?->user?->name ?? 'Unassigned' }}</td>
                        <td class="text-danger small">{{ $c->due_at?->format('d M Y H:i') }}</td>
                        <td><span class="badge badge-{{ $c->status }}">{{ ucfirst(str_replace('_',' ',$c->status)) }}</span></td>
                        <td>
                            <a href="{{ route('admin.complaints.show', $c->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#transfer-{{ $c->id }}"><i class="bi bi-arrow-left-right"></i></button>
                        </td>
                    </tr>
                    <div class="modal fade" id="transfer-{{ $c->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('admin.chief-officer.transfer', $c->id) }}">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title">Transfer {{ $c->complaint_no }}</h6></div>
                                    <div class="modal-body">
                                        <label class="form-label small">New Note</label>
                                        <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="Reason for transfer"></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-warning btn-sm">Transfer</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No overdue complaints</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
