<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Compaint Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        :root { --primary: #1a237e; --accent: #2196F3; }
        body { background: #f5f6fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 250px; min-height: 100vh; background: var(--primary); position: fixed; top: 0; left: 0; z-index: 1000; }
        .sidebar .logo { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar .logo h5 { color: #fff; margin: 0; font-weight: 700; }
        .sidebar .logo small { color: rgba(255,255,255,0.6); }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 10px 20px; border-radius: 0; transition: all 0.2s; display: flex; align-items: center; gap: 10px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: #fff; }
        .sidebar .nav-label { color: rgba(255,255,255,0.4); font-size: 11px; text-transform: uppercase; letter-spacing: 1px; padding: 15px 20px 5px; }
        .main-content { margin-left: 250px; padding: 20px; }
        .topbar { background: #fff; padding: 15px 20px; margin: -20px -20px 20px; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: between; align-items: center; }
        .stat-card { background: #fff; border-radius: 12px; padding: 20px; border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .stat-card .icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
        .badge-pending { background: #fff3e0; color: #e65100; }
        .badge-in_progress { background: #e8eaf6; color: #3949ab; }
        .badge-resolved { background: #e8f5e9; color: #2e7d32; }
        .badge-rejected { background: #ffebee; color: #c62828; }
        .badge-closed { background: #f5f5f5; color: #424242; }
        .badge-assigned { background: #e3f2fd; color: #1565c0; }
        .table th { font-size: 13px; font-weight: 600; color: #666; border-top: none; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        @media (max-width: 768px) { .sidebar { display: none; } .main-content { margin-left: 0; } }
    </style>
    @stack('styles')
</head>
<body>
<div class="sidebar">
    <div class="logo">
        <h5><i class="bi bi-building-check"></i> Compaint</h5>
        <small>Admin Panel</small>
    </div>
    <nav class="mt-2">
        <span class="nav-label">Main</span>
        <a href="{{ route('admin.dashboard') }}" class="nav-link @if(request()->routeIs('admin.dashboard')) active @endif">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="{{ route('admin.complaints.index') }}" class="nav-link @if(request()->routeIs('admin.complaints.*')) active @endif">
            <i class="bi bi-clipboard2-check"></i> Complaints
        </a>
        <span class="nav-label">Management</span>
        <a href="{{ route('admin.users.index') }}" class="nav-link @if(request()->routeIs('admin.users.*')) active @endif">
            <i class="bi bi-people"></i> Citizens
        </a>
        <a href="{{ route('admin.employees.index') }}" class="nav-link @if(request()->routeIs('admin.employees.*')) active @endif">
            <i class="bi bi-person-badge"></i> Employees
        </a>
        <span class="nav-label">Insights</span>
        <a href="{{ route('admin.analytics.index') }}" class="nav-link @if(request()->routeIs('admin.analytics.*')) active @endif">
            <i class="bi bi-graph-up"></i> Analytics
        </a>
        <a href="{{ route('admin.reports.index') }}" class="nav-link @if(request()->routeIs('admin.reports.*')) active @endif">
            <i class="bi bi-file-earmark-bar-graph"></i> Reports
        </a>
        <span class="nav-label">System</span>
        <a href="{{ route('admin.notifications.index') }}" class="nav-link @if(request()->routeIs('admin.notifications.*')) active @endif">
            <i class="bi bi-bell"></i> Notifications
        </a>
        <a href="{{ route('admin.settings.index') }}" class="nav-link @if(request()->routeIs('admin.settings.*')) active @endif">
            <i class="bi bi-gear"></i> Settings
        </a>
        @if(auth()->user()->hasRole('super_admin') || auth()->user()->isSuperAdmin())
        <a href="{{ route('admin.roles.index') }}" class="nav-link @if(request()->routeIs('admin.roles.*')) active @endif">
            <i class="bi bi-shield-lock"></i> Roles & Permissions
        </a>
        <a href="{{ route('admin.audit-logs.index') }}" class="nav-link @if(request()->routeIs('admin.audit-logs.*')) active @endif">
            <i class="bi bi-journal-text"></i> Audit Logs
        </a>
        @endif
        @if(auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('admin'))
        <a href="{{ route('admin.wards.index') }}" class="nav-link @if(request()->routeIs('admin.wards.*')) active @endif">
            <i class="bi bi-geo-alt"></i> Wards
        </a>
        <a href="{{ route('admin.escalation-rules.index') }}" class="nav-link @if(request()->routeIs('admin.escalation-rules.*')) active @endif">
            <i class="bi bi-arrow-up-circle"></i> Escalation Rules
        </a>
        @endif

        @if(auth()->user()->hasRole('chief_officer') || auth()->user()->isSuperAdmin())
        <span class="nav-label">Chief Officer</span>
        <a href="{{ route('admin.chief-officer.dashboard') }}" class="nav-link @if(request()->routeIs('admin.chief-officer.dashboard')) active @endif">
            <i class="bi bi-speedometer"></i> CO Dashboard
        </a>
        <a href="{{ route('admin.chief-officer.pending') }}" class="nav-link @if(request()->routeIs('admin.chief-officer.pending')) active @endif">
            <i class="bi bi-hourglass-split"></i> Pending Complaints
        </a>
        <a href="{{ route('admin.chief-officer.overdue') }}" class="nav-link @if(request()->routeIs('admin.chief-officer.overdue')) active @endif">
            <i class="bi bi-exclamation-triangle"></i> Overdue Complaints
        </a>
        <a href="{{ route('admin.chief-officer.officer-performance') }}" class="nav-link @if(request()->routeIs('admin.chief-officer.officer-performance')) active @endif">
            <i class="bi bi-bar-chart"></i> Officer Performance
        </a>
        <a href="{{ route('admin.chief-officer.citizen-feedback') }}" class="nav-link @if(request()->routeIs('admin.chief-officer.citizen-feedback')) active @endif">
            <i class="bi bi-chat-square-text"></i> Citizen Feedback
        </a>
        <a href="{{ route('admin.chief-officer.heatmap') }}" class="nav-link @if(request()->routeIs('admin.chief-officer.heatmap')) active @endif">
            <i class="bi bi-map"></i> Complaint Heatmap
        </a>
        <a href="{{ route('admin.chief-officer.monthly-reports') }}" class="nav-link @if(request()->routeIs('admin.chief-officer.monthly-reports')) active @endif">
            <i class="bi bi-file-earmark-bar-graph"></i> Monthly Reports
        </a>
        <a href="{{ route('admin.meetings.index') }}" class="nav-link @if(request()->routeIs('admin.meetings.*')) active @endif">
            <i class="bi bi-calendar-check"></i> CEO Meeting Slots
        </a>
        @endif

        @if(auth()->user()->hasRole('department_head') || auth()->user()->isSuperAdmin())
        <span class="nav-label">Department Head</span>
        <a href="{{ route('admin.department-head.index') }}" class="nav-link @if(request()->routeIs('admin.department-head.index')) active @endif">
            <i class="bi bi-diagram-3"></i> Department Complaints
        </a>
        <a href="{{ route('admin.department-head.monitor-staff') }}" class="nav-link @if(request()->routeIs('admin.department-head.monitor-staff')) active @endif">
            <i class="bi bi-people"></i> Monitor Staff
        </a>
        <a href="{{ route('admin.department-head.report') }}" class="nav-link @if(request()->routeIs('admin.department-head.report')) active @endif">
            <i class="bi bi-graph-up"></i> Department Report
        </a>
        @endif

        @if(auth()->user()->hasRole('field_officer') || auth()->user()->isSuperAdmin())
        <span class="nav-label">Field Officer</span>
        <a href="{{ route('admin.field-officer.index') }}" class="nav-link @if(request()->routeIs('admin.field-officer.*')) active @endif">
            <i class="bi bi-cone-striped"></i> My Assignments
        </a>
        @endif

        @if(auth()->user()->hasRole('ward_officer') || auth()->user()->isSuperAdmin())
        <span class="nav-label">Ward Officer</span>
        <a href="{{ route('admin.ward-officer.index') }}" class="nav-link @if(request()->routeIs('admin.ward-officer.index')) active @endif">
            <i class="bi bi-signpost-split"></i> Ward Complaints
        </a>
        <a href="{{ route('admin.ward-officer.stats') }}" class="nav-link @if(request()->routeIs('admin.ward-officer.stats')) active @endif">
            <i class="bi bi-clipboard-data"></i> Ward Stats
        </a>
        <a href="{{ route('admin.ward-officer.report') }}" class="nav-link @if(request()->routeIs('admin.ward-officer.report')) active @endif">
            <i class="bi bi-file-earmark-text"></i> Ward Report
        </a>
        @endif

        @if(auth()->user()->hasRole('mayor') || auth()->user()->isSuperAdmin())
        <span class="nav-label">Mayor</span>
        <a href="{{ route('admin.mayor.dashboard') }}" class="nav-link @if(request()->routeIs('admin.mayor.dashboard')) active @endif">
            <i class="bi bi-bank"></i> City Dashboard
        </a>
        <a href="{{ route('admin.mayor.department-performance') }}" class="nav-link @if(request()->routeIs('admin.mayor.department-performance')) active @endif">
            <i class="bi bi-building"></i> Department Performance
        </a>
        <a href="{{ route('admin.mayor.ward-comparison') }}" class="nav-link @if(request()->routeIs('admin.mayor.ward-comparison')) active @endif">
            <i class="bi bi-bar-chart-steps"></i> Ward Comparison
        </a>
        <a href="{{ route('admin.mayor.citizen-satisfaction') }}" class="nav-link @if(request()->routeIs('admin.mayor.citizen-satisfaction')) active @endif">
            <i class="bi bi-emoji-smile"></i> Citizen Satisfaction
        </a>
        <a href="{{ route('admin.mayor.top-officers') }}" class="nav-link @if(request()->routeIs('admin.mayor.top-officers')) active @endif">
            <i class="bi bi-trophy"></i> Top Officers
        </a>
        <a href="{{ route('admin.mayor.monthly-reports') }}" class="nav-link @if(request()->routeIs('admin.mayor.monthly-reports')) active @endif">
            <i class="bi bi-file-earmark-bar-graph"></i> Monthly Reports
        </a>
        @endif
    </nav>
    <div class="mt-auto p-3" style="position: absolute; bottom: 0; width: 100%;">
        <div class="d-flex align-items-center gap-2 text-white-50 small">
            <i class="bi bi-person-circle fs-5 text-white"></i>
            <div>
                <div class="text-white fw-semibold">{{ auth()->user()->name }}</div>
                <div>{{ ucfirst(str_replace('_', ' ', auth()->user()->role?->name ?? 'admin')) }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-light w-100">
                <i class="bi bi-box-arrow-right"></i> Logout
            </button>
        </form>
    </div>
</div>

<div class="main-content">
    <div class="topbar d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold">@yield('title', 'Dashboard')</h6>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small">{{ now()->format('D, d M Y') }}</span>
            <a href="{{ route('admin.notifications.index') }}" class="btn btn-light btn-sm position-relative">
                <i class="bi bi-bell"></i>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @yield('content')
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
