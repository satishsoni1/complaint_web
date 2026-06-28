@extends('layouts.admin')
@section('title', 'System Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    <div class="row g-3">
        @foreach($settings as $group => $groupSettings)
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 text-capitalize">{{ str_replace('_', ' ', $group) }} Settings</h6>
                    <div class="row g-3">
                        @foreach($groupSettings as $setting)
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">{{ $setting['label'] ?? $setting['key'] }}</label>
                            @if($setting['type'] === 'boolean')
                                <div class="form-check form-switch">
                                    <input type="hidden" name="{{ $setting['key'] }}" value="0">
                                    <input class="form-check-input" type="checkbox" name="{{ $setting['key'] }}" value="1" @checked($setting['value'])>
                                </div>
                            @else
                                <input type="{{ $setting['type'] === 'integer' ? 'number' : 'text' }}"
                                       name="{{ $setting['key'] }}"
                                       class="form-control form-control-sm"
                                       value="{{ $setting['value'] }}">
                            @endif
                            @if($setting['description'])
                                <div class="small text-muted mt-1">{{ $setting['description'] }}</div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    <div class="mt-3">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i>Save Settings
        </button>
    </div>
</form>
@endsection
