@extends('layouts.admin')
@section('title', 'Complaint ' . $complaint->complaint_no)

@section('content')
<div class="row g-3">
    <div class="col-md-8">
        <!-- Complaint Details -->
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">{{ $complaint->complaint_no }}</h5>
                        <span class="badge badge-{{ $complaint->status }} me-1">{{ ucfirst(str_replace('_', ' ', $complaint->status)) }}</span>
                        <span class="badge bg-{{ match($complaint->priority) { 'critical' => 'danger', 'high' => 'warning', 'medium' => 'info', default => 'secondary' } }}">{{ ucfirst($complaint->priority) }} Priority</span>
                    </div>
                    <small class="text-muted">{{ $complaint->created_at->format('d M Y, h:i A') }}</small>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="small text-muted">Division</div>
                        <div class="fw-semibold">{{ $complaint->division?->name }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Category</div>
                        <div class="fw-semibold">{{ $complaint->category?->name }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Location</div>
                        <div class="fw-semibold">{{ $complaint->location }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Ward No</div>
                        <div class="fw-semibold">{{ $complaint->ward_no ?? 'N/A' }}</div>
                    </div>
                    <div class="col-12">
                        <div class="small text-muted">Description</div>
                        <div>{{ $complaint->description }}</div>
                    </div>
                </div>

                @if($complaint->media_paths)
                <div class="row g-2">
                    @foreach($complaint->media_urls as $url)
                    <div class="col-md-3">
                        <img src="{{ $url }}" class="img-fluid rounded" alt="Attachment">
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <!-- Timeline -->
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Timeline</h6>
                <div class="timeline">
                    @foreach($complaint->timelines as $event)
                    <div class="d-flex gap-3 mb-3">
                        <div class="text-center">
                            <div class="rounded-circle d-flex align-items-center justify-content-center"
                                 style="width:32px;height:32px;background:#e3f2fd;color:#1565c0;flex-shrink:0">
                                <i class="bi bi-{{ match($event->actor_type) { 'admin' => 'person-gear', 'employee' => 'person-badge', 'citizen' => 'person', default => 'robot' } }} small"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $event->title }}</div>
                            @if($event->description)
                                <div class="small text-muted">{{ $event->description }}</div>
                            @endif
                            <div class="small text-muted">{{ $event->created_at->format('d M Y, h:i A') }} • {{ ucfirst($event->actor_type) }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Citizen Info -->
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Citizen Details</h6>
                <div class="small text-muted">Name</div>
                <div class="fw-semibold mb-2">{{ $complaint->user?->name ?? 'Anonymous' }}</div>
                @if(!$complaint->is_anonymous)
                <div class="small text-muted">Phone</div>
                <div class="fw-semibold mb-2">{{ $complaint->user?->phone }}</div>
                <div class="small text-muted">Ward</div>
                <div class="fw-semibold">{{ $complaint->user?->ward_no ?? 'N/A' }}</div>
                @endif
            </div>
        </div>

        <!-- Update Status -->
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Update Status</h6>
                <form method="POST" action="{{ route('admin.complaints.status', $complaint->id) }}">
                    @csrf
                    <div class="mb-2">
                        <select name="status" class="form-select form-select-sm" required>
                            @foreach(['assigned','in_progress','resolved','closed','rejected'] as $s)
                                <option value="{{ $s }}" @selected($complaint->status === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="Add note (optional)"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">Update Status</button>
                </form>
            </div>
        </div>

        <!-- Assign Employee -->
        @if($employees->count() > 0)
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Assign Employee</h6>
                <form method="POST" action="{{ route('admin.complaints.assign', $complaint->id) }}">
                    @csrf
                    <div class="mb-2">
                        <select name="employee_id" class="form-select form-select-sm" required>
                            <option value="">Select Employee</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" @selected($complaint->assigned_to === $emp->id)>
                                    {{ $emp->user?->name }} — {{ $emp->designation }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Assign</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
