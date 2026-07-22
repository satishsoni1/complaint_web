@extends('layouts.admin')
@section('title', 'Edit Role — ' . ucwords(str_replace('_', ' ', $role->name)))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-4">Permissions for {{ ucwords(str_replace('_', ' ', $role->name)) }}</h6>
                <form method="POST" action="{{ route('admin.roles.update', $role->id) }}">
                    @csrf
                    @foreach($catalog as $group => $permissions)
                    <div class="mb-4">
                        <div class="fw-semibold small text-muted text-uppercase mb-2">{{ $group }}</div>
                        <div class="row g-2">
                            @foreach($permissions as $perm)
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm }}"
                                        id="perm-{{ $perm }}" @checked(in_array($perm, $role->permissions ?? []))>
                                    <label class="form-check-label small" for="perm-{{ $perm }}">{{ $perm }}</label>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Save Permissions</button>
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
