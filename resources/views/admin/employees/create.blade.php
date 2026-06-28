@extends('layouts.admin')
@section('title', 'Add Employee')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-4">Add New Employee</h6>
                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.employees.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employee Code *</label>
                            <input type="text" name="employee_code" class="form-control" value="{{ old('employee_code') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Division *</label>
                            <select name="division_id" class="form-select" required>
                                <option value="">Select Division</option>
                                @foreach($divisions as $d)
                                    <option value="{{ $d->id }}" @selected(old('division_id') == $d->id)>{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation *</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation (Marathi)</label>
                            <input type="text" name="designation_mr" class="form-control" value="{{ old('designation_mr') }}">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Create Employee</button>
                        <a href="{{ route('admin.employees.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
