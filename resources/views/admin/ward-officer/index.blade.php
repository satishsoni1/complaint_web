@extends('layouts.admin')
@section('title', 'Ward ' . $wardNo . ' Complaints')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    @foreach(['pending','assigned','in_progress','resolved','closed','rejected'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="division_id" class="form-select form-select-sm">
                    <option value="">All Divisions</option>
                    @foreach($divisions as $d)
                        <option value="{{ $d->id }}" @selected(request('division_id') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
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
            <h6 class="mb-0 fw-semibold">{{ $complaints->total() }} Complaints — Ward {{ $wardNo }}</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Complaint No</th><th>Citizen</th><th>Division</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @forelse($complaints as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->complaint_no }}</td>
                        <td>{{ $c->user?->name ?? 'Anonymous' }}</td>
                        <td>{{ $c->division?->name ?? '—' }}</td>
                        <td><span class="badge badge-{{ $c->status }}">{{ ucfirst(str_replace('_',' ',$c->status)) }}</span></td>
                        <td>
                            <a href="{{ route('admin.complaints.show', $c->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                            @if($c->status === 'pending')
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#assign-{{ $c->id }}"><i class="bi bi-send"></i></button>
                            @endif
                        </td>
                    </tr>
                    <div class="modal fade" id="assign-{{ $c->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="{{ route('admin.ward-officer.assign-department', $c->id) }}">
                                    @csrf
                                    <div class="modal-header"><h6 class="modal-title">Assign to Department</h6></div>
                                    <div class="modal-body">
                                        <select name="division_id" class="form-select form-select-sm" required>
                                            <option value="">Select Division</option>
                                            @foreach($divisions as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Assign</button></div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <tr><td colspan="5" class="text-center py-5 text-muted">No complaints found for this ward</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
