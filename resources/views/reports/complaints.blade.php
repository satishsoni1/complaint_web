<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        h1 { color: #1a237e; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th { background: #1a237e; color: #fff; padding: 8px; text-align: left; }
        td { padding: 6px 8px; border-bottom: 1px solid #eee; }
        tr:nth-child(even) { background: #f5f5f5; }
        .header { margin-bottom: 20px; }
        .meta { color: #666; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $report['title'] }}</h1>
        <div class="meta">Generated: {{ $generated_at }} | Total Records: {{ count($complaints) }}</div>
    </div>
    <table>
        <thead>
            <tr>
                <th>Complaint No</th>
                <th>Division</th>
                <th>Category</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Location</th>
                <th>Ward</th>
                <th>Created</th>
                <th>Resolved</th>
            </tr>
        </thead>
        <tbody>
            @foreach($complaints as $c)
            <tr>
                <td>{{ $c['complaint_no'] }}</td>
                <td>{{ $c['division']['name'] ?? '' }}</td>
                <td>{{ $c['category']['name'] ?? '' }}</td>
                <td>{{ ucfirst(str_replace('_',' ',$c['status'])) }}</td>
                <td>{{ ucfirst($c['priority']) }}</td>
                <td>{{ $c['location'] }}</td>
                <td>{{ $c['ward_no'] ?? '' }}</td>
                <td>{{ \Carbon\Carbon::parse($c['created_at'])->format('d M Y') }}</td>
                <td>{{ isset($c['resolved_at']) ? \Carbon\Carbon::parse($c['resolved_at'])->format('d M Y') : '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
