@extends('layouts.admin')
@section('title', 'Notifications')

@section('content')
<div class="row g-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Broadcast Announcement</h6>
                <form method="POST" action="{{ route('admin.notifications.broadcast') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">Title (English)</label>
                        <input type="text" name="title" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Title (Marathi)</label>
                        <input type="text" name="title_mr" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Message (English)</label>
                        <textarea name="body" class="form-control form-control-sm" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Message (Marathi)</label>
                        <textarea name="body_mr" class="form-control form-control-sm" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-broadcast me-1"></i>Send Broadcast
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-body p-0">
                <div class="p-3 border-bottom fw-semibold">Recent Notifications</div>
                <div class="list-group list-group-flush">
                    @forelse($notifications as $notif)
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="fw-semibold small">{{ $notif->title }}</div>
                                <div class="text-muted small">{{ $notif->body }}</div>
                                <div class="text-muted" style="font-size:11px">
                                    @if($notif->is_broadcast)
                                        <span class="badge bg-info text-dark">Broadcast</span>
                                    @else
                                        To: {{ $notif->user?->name }}
                                    @endif
                                    • {{ $notif->type }}
                                </div>
                            </div>
                            <small class="text-muted flex-shrink-0">{{ $notif->created_at->diffForHumans() }}</small>
                        </div>
                    </div>
                    @empty
                    <div class="list-group-item text-center py-4 text-muted">No notifications</div>
                    @endforelse
                </div>
                <div class="p-2">{{ $notifications->links() }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
