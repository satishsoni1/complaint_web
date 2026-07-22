@extends('layouts.admin')
@section('title', 'Edit Escalation Rule')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-4">Edit Escalation Rule</h6>
                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)<div>• {{ $error }}</div>@endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.escalation-rules.update', $rule->id) }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Division</label>
                            <select name="division_id" class="form-select">
                                <option value="">Any Division</option>
                                @foreach($divisions as $d)
                                    <option value="{{ $d->id }}" @selected(old('division_id', $rule->division_id) == $d->id)>{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select">
                                <option value="">Any Priority</option>
                                @foreach(['low','medium','high','critical'] as $p)
                                    <option value="{{ $p }}" @selected(old('priority', $rule->priority) == $p)>{{ ucfirst($p) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">SLA Breach Hours *</label>
                            <input type="number" name="sla_breach_hours" class="form-control" value="{{ old('sla_breach_hours', $rule->sla_breach_hours) }}" min="1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Escalate To Role *</label>
                            <select name="escalate_to_role" class="form-select" required>
                                @foreach($roles as $r)
                                    <option value="{{ $r }}" @selected(old('escalate_to_role', $rule->escalate_to_role) == $r)>{{ ucwords(str_replace('_', ' ', $r)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">Status</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active', $rule->is_active))>
                                <label class="form-check-label">Active</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="{{ route('admin.escalation-rules.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
