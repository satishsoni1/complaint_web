@extends('layouts.admin')
@section('title', 'Department Performance')

@section('content')
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Division</th><th>Total</th><th>Resolved</th><th>Resolution Rate</th><th>Avg Resolution</th></tr>
                </thead>
                <tbody>
                    @foreach($divisions as $d)
                    <tr>
                        <td class="fw-semibold">{{ $d['name'] }}</td>
                        <td>{{ $d['total'] }}</td>
                        <td>{{ $d['resolved'] }}</td>
                        <td>{{ $d['total'] > 0 ? round(($d['resolved'] / $d['total']) * 100, 1) : 0 }}%</td>
                        <td>{{ $d['avg_resolution'] }}h</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
