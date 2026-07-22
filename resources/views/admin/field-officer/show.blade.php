@extends('layouts.admin')
@section('title', 'Complaint ' . $complaint->complaint_no)

@section('content')
<div class="row g-3">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h6 class="fw-semibold mb-1">{{ $complaint->complaint_no }}</h6>
                        <span class="badge badge-{{ $complaint->status }}">{{ ucfirst(str_replace('_',' ',$complaint->status)) }}</span>
                        <span class="badge bg-{{ match($complaint->priority) { 'critical' => 'danger', 'high' => 'warning', 'medium' => 'info', default => 'secondary' } }}">{{ ucfirst($complaint->priority) }}</span>
                    </div>
                    @if($complaint->latitude && $complaint->longitude)
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $complaint->latitude }},{{ $complaint->longitude }}" target="_blank" class="btn btn-sm btn-primary">
                        <i class="bi bi-signpost-2 me-1"></i>Navigate
                    </a>
                    @endif
                </div>
                <p>{{ $complaint->description }}</p>
                <div class="small text-muted mb-1"><i class="bi bi-geo-alt me-1"></i>{{ $complaint->location }} (Ward {{ $complaint->ward_no }})</div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Update Progress</h6>
                <form method="POST" action="{{ route('admin.field-officer.progress', $complaint->id) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-8">
                        <input type="range" name="progress_percent" min="0" max="100" value="{{ $complaint->progress_percent }}" class="form-range">
                    </div>
                    <div class="col-4"><button type="submit" class="btn btn-primary btn-sm w-100">Update</button></div>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="fw-semibold mb-2">Before Photo</h6>
                        <form method="POST" action="{{ route('admin.field-officer.upload-before', $complaint->id) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="image" class="form-control form-control-sm mb-2" accept="image/*" required>
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Upload Before</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="fw-semibold mb-2">After Photo</h6>
                        <form method="POST" action="{{ route('admin.field-officer.upload-after', $complaint->id) }}" enctype="multipart/form-data">
                            @csrf
                            <input type="file" name="image" class="form-control form-control-sm mb-2" accept="image/*" required>
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Upload After</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if($complaint->attachments->isNotEmpty())
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Attachments</h6>
                <div class="row g-2">
                    @foreach($complaint->attachments as $a)
                    <div class="col-md-3">
                        <img src="{{ asset('storage/' . $a->file_path) }}" class="img-fluid rounded mb-1" style="height:100px;object-fit:cover;width:100%">
                        <div class="small text-muted">{{ ucfirst($a->stage) }} — <span class="badge bg-{{ match($a->ai_verdict) { 'authentic' => 'success', 'suspicious' => 'warning', 'fake' => 'danger', default => 'secondary' } }}">{{ ucfirst($a->ai_verdict) }}</span></div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Add Remark</h6>
                <form method="POST" action="{{ route('admin.field-officer.remark', $complaint->id) }}">
                    @csrf
                    <textarea name="remark" class="form-control form-control-sm mb-2" rows="2" required></textarea>
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Add Remark</button>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Request Material</h6>
                <form method="POST" action="{{ route('admin.field-officer.request-material', $complaint->id) }}" class="row g-2">
                    @csrf
                    <div class="col-8"><input type="text" name="material" class="form-control form-control-sm" placeholder="e.g. Asphalt, barricades..." required></div>
                    <div class="col-4"><button type="submit" class="btn btn-outline-warning btn-sm w-100">Request</button></div>
                </form>
            </div>
        </div>

        @if(!in_array($complaint->status, ['resolved', 'closed']))
        <form method="POST" action="{{ route('admin.field-officer.complete', $complaint->id) }}" onsubmit="return confirm('Mark this complaint as resolved?')">
            @csrf
            <button type="submit" class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i>Mark as Resolved</button>
        </form>
        @endif
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Timeline</h6>
                @foreach($complaint->timelines as $t)
                <div class="mb-3 pb-3 border-bottom">
                    <div class="small fw-semibold">{{ $t->title }}</div>
                    <div class="small text-muted">{{ $t->description }}</div>
                    <div class="small text-muted">{{ $t->created_at->format('d M Y H:i') }} — {{ $t->creator?->name ?? ucfirst($t->actor_type) }}</div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
