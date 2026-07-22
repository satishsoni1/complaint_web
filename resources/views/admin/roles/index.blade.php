@extends('layouts.admin')
@section('title', 'Roles & Permissions')

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="p-3 border-bottom fw-semibold">System Roles</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Role</th>
                        <th>Permissions</th>
                        <th>Users</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                    <tr>
                        <td class="fw-semibold">{{ ucwords(str_replace('_', ' ', $role->name)) }}</td>
                        <td class="small">
                            @if(in_array('*', $role->permissions ?? []))
                                <span class="badge bg-dark">All Permissions</span>
                            @else
                                @foreach(array_slice($role->permissions ?? [], 0, 5) as $perm)
                                    <span class="badge bg-light text-dark border me-1 mb-1">{{ $perm }}</span>
                                @endforeach
                                @if(count($role->permissions ?? []) > 5)
                                    <span class="badge bg-light text-dark border">+{{ count($role->permissions) - 5 }} more</span>
                                @endif
                            @endif
                        </td>
                        <td>{{ $role->users()->count() }}</td>
                        <td>
                            @if($role->name !== 'super_admin')
                            <a href="{{ route('admin.roles.edit', $role->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            @else
                            <span class="text-muted small">Full access — locked</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
