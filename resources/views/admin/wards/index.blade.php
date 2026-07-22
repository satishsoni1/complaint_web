@extends('layouts.admin')
@section('title', 'Wards')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search ward..." value="{{ request('search') }}">
        <button type="submit" class="btn btn-outline-secondary btn-sm">Search</button>
    </form>
    <a href="{{ route('admin.wards.create') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Add Ward
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ward No</th>
                        <th>Name</th>
                        <th>Zone</th>
                        <th>Population</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($wards as $ward)
                    <tr>
                        <td class="fw-semibold">{{ $ward->ward_no }}</td>
                        <td>{{ $ward->name }}<br><small class="text-muted">{{ $ward->name_mr }}</small></td>
                        <td>{{ $ward->zone ?? '—' }}</td>
                        <td>{{ $ward->population ? number_format($ward->population) : '—' }}</td>
                        <td>
                            <span class="badge bg-{{ $ward->is_active ? 'success' : 'secondary' }}">
                                {{ $ward->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.wards.edit', $ward->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.wards.destroy', $ward->id) }}" class="d-inline" onsubmit="return confirm('Remove this ward?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No wards found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $wards->links() }}</div>
    </div>
</div>
@endsection
