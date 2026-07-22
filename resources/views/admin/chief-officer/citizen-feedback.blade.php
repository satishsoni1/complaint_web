@extends('layouts.admin')
@section('title', 'Citizen Feedback')

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Complaint No</th><th>Citizen</th><th>Division</th><th>Rating</th><th>Feedback</th><th>Date</th></tr>
                </thead>
                <tbody>
                    @forelse($complaints as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->complaint_no }}</td>
                        <td>{{ $c->user?->name ?? 'Anonymous' }}</td>
                        <td>{{ $c->division?->name }}</td>
                        <td>
                            @for($i = 1; $i <= 5; $i++)
                                <i class="bi bi-star{{ $i <= $c->rating ? '-fill text-warning' : ' text-muted' }}"></i>
                            @endfor
                        </td>
                        <td class="small">{{ Str::limit($c->feedback, 60) }}</td>
                        <td class="small">{{ $c->created_at->format('d M Y') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">No feedback submitted yet</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $complaints->links() }}</div>
    </div>
</div>
@endsection
