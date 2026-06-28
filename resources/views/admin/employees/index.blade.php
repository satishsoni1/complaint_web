@extends('layouts.admin')
@section('title', 'Employees')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="{{ request('search') }}">
        <select name="division_id" class="form-select form-select-sm">
            <option value="">All Divisions</option>
            @foreach($divisions as $d)
                <option value="{{ $d->id }}" @selected(request('division_id') == $d->id)>{{ $d->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
    <a href="{{ route('admin.employees.create') }}" class="btn btn-success btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Add Employee
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Employee</th>
                    <th>Code</th>
                    <th>Division</th>
                    <th>Designation</th>
                    <th>Assigned</th>
                    <th>Resolved</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $emp->user?->name }}</div>
                        <small class="text-muted">{{ $emp->user?->phone }}</small>
                    </td>
                    <td><code>{{ $emp->employee_code }}</code></td>
                    <td>{{ $emp->division?->name }}</td>
                    <td class="small">{{ $emp->designation }}</td>
                    <td>{{ $emp->pending_complaints_count }}</td>
                    <td>{{ $emp->resolved_complaints_count }}</td>
                    <td><span class="badge bg-{{ $emp->is_active ? 'success' : 'secondary' }}">{{ $emp->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td>
                        <a href="{{ route('admin.employees.show', $emp->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                        <form method="POST" action="{{ route('admin.employees.toggle', $emp->id) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-outline-{{ $emp->is_active ? 'danger' : 'success' }}" type="submit">
                                <i class="bi bi-{{ $emp->is_active ? 'slash' : 'check' }}-circle"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5 text-muted">No employees found</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-3">{{ $employees->links() }}</div>
    </div>
</div>
@endsection
