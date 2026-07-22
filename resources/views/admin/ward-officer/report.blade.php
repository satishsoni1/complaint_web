@extends('layouts.admin')
@section('title', 'Ward Report')

@section('content')
<div class="row g-3">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Complaints by Division — Ward {{ $wardNo }}</h6>
                <table class="table table-sm">
                    <tbody>
                        @forelse($byDivision as $name => $count)
                        <tr><td>{{ $name ?? 'Unassigned' }}</td><td class="text-end fw-semibold">{{ $count }}</td></tr>
                        @empty
                        <tr><td class="text-muted text-center">No data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Complaints by Status</h6>
                <table class="table table-sm">
                    <tbody>
                        @forelse($byStatus as $status => $count)
                        <tr><td><span class="badge badge-{{ $status }}">{{ ucfirst(str_replace('_',' ',$status)) }}</span></td><td class="text-end fw-semibold">{{ $count }}</td></tr>
                        @empty
                        <tr><td class="text-muted text-center">No data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
