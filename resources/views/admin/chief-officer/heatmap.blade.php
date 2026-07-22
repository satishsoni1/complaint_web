@extends('layouts.admin')
@section('title', 'Complaint Heatmap')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>#complaintMap { height: 600px; border-radius: 12px; }</style>
@endpush

@section('content')
<div class="card">
    <div class="card-body">
        <h6 class="fw-semibold mb-3">Complaint Location Map</h6>
        <div id="complaintMap"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('complaintMap').setView([20.7002, 77.0082], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
}).addTo(map);

const statusColors = {
    pending: '#FF9800', assigned: '#2196F3', in_progress: '#9C27B0',
    resolved: '#4CAF50', closed: '#607D8B', rejected: '#F44336',
};

fetch('{{ route('admin.chief-officer.heatmap-data') }}')
    .then(res => res.json())
    .then(res => {
        (res.data || []).forEach(c => {
            if (!c.latitude || !c.longitude) return;
            L.circleMarker([c.latitude, c.longitude], {
                radius: 7,
                fillColor: statusColors[c.status] || '#9E9E9E',
                color: '#fff',
                weight: 1,
                fillOpacity: 0.85,
            }).bindPopup(`#${c.id} — ${c.status} (${c.priority})`).addTo(map);
        });
    });
</script>
@endpush
