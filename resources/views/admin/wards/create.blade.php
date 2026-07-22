@extends('layouts.admin')
@section('title', 'Add Ward')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-4">Add New Ward</h6>
                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.wards.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Ward Name *</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ward Name (Marathi)</label>
                            <input type="text" name="name_mr" class="form-control" value="{{ old('name_mr') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ward No *</label>
                            <input type="text" name="ward_no" class="form-control" value="{{ old('ward_no') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Zone</label>
                            <input type="text" name="zone" class="form-control" value="{{ old('zone') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Population</label>
                            <input type="number" name="population" class="form-control" value="{{ old('population') }}">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create Ward</button>
                        <a href="{{ route('admin.wards.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
