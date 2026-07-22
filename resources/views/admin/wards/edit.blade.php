@extends('layouts.admin')
@section('title', 'Edit Ward')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-4">Edit Ward</h6>
                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.wards.update', $ward->id) }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Ward Name *</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $ward->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ward Name (Marathi)</label>
                            <input type="text" name="name_mr" class="form-control" value="{{ old('name_mr', $ward->name_mr) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ward No *</label>
                            <input type="text" name="ward_no" class="form-control" value="{{ old('ward_no', $ward->ward_no) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Zone</label>
                            <input type="text" name="zone" class="form-control" value="{{ old('zone', $ward->zone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Population</label>
                            <input type="number" name="population" class="form-control" value="{{ old('population', $ward->population) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $ward->is_active))>
                                <label class="form-check-label">Active</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="{{ route('admin.wards.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
