@extends('layouts.admin')
@section('title', 'My Assignments')

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    @foreach(['assigned','in_progress','resolved','closed'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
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
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Complaint No</th><th>Division</th><th>Location</th><th>Progress</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @forelse($complaints as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->complaint_no }}</td>
                        <td>{{ $c->division?->name }}</td>
                        <td class="small text-muted">{{ Str::limit($c->location, 30) }}</td>
                        <td style="width:120px">
                            <div class="progress" style="height:6px">
                                <div class="progress-bar" style="width:{{ $c->progress_percent }}%"></div>
                            </div>
                            <small class="text-muted">{{ $c->progress_percent }}%</small>
                        </td>
                        <td><span class="badge badge-{{ $c->status }}">{{ ucfirst(str_replace('_',' ',$c->status)) }}</span></td>
                        <td><a href="{{ route('admin.field-officer.show', $c->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No assigned complaints</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
