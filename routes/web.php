<?php

use App\Http\Controllers\Admin\AnalyticsAdminController;
use App\Http\Controllers\Admin\AuditLogAdminController;
use App\Http\Controllers\Admin\AuthAdminController;
use App\Http\Controllers\Admin\ChiefOfficerController;
use App\Http\Controllers\Admin\ComplaintAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentHeadController;
use App\Http\Controllers\Admin\EmployeeAdminController;
use App\Http\Controllers\Admin\EscalationRuleAdminController;
use App\Http\Controllers\Admin\FieldOfficerController;
use App\Http\Controllers\Admin\MayorController;
use App\Http\Controllers\Admin\MeetingSlotAdminController;
use App\Http\Controllers\Admin\NotificationAdminController;
use App\Http\Controllers\Admin\ReportAdminController;
use App\Http\Controllers\Admin\RoleAdminController;
use App\Http\Controllers\Admin\SettingAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\WardAdminController;
use App\Http\Controllers\Admin\WardOfficerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

// Admin Auth
Route::prefix('admin')->group(function () {
    Route::get('/login', [AuthAdminController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AuthAdminController::class, 'login'])->name('admin.login.submit');
    Route::post('/logout', [AuthAdminController::class, 'logout'])->name('admin.logout');
});

// Admin Panel (requires auth)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Complaints
    Route::get('/complaints', [ComplaintAdminController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/{id}', [ComplaintAdminController::class, 'show'])->name('complaints.show');
    Route::post('/complaints/{id}/status', [ComplaintAdminController::class, 'updateStatus'])->name('complaints.status');
    Route::post('/complaints/{id}/assign', [ComplaintAdminController::class, 'assign'])->name('complaints.assign');
    Route::delete('/complaints/{id}', [ComplaintAdminController::class, 'destroy'])->name('complaints.destroy');

    // Users
    Route::get('/users', [UserAdminController::class, 'index'])->name('users.index');
    Route::get('/users/{id}', [UserAdminController::class, 'show'])->name('users.show');
    Route::post('/users/{id}/toggle', [UserAdminController::class, 'toggle'])->name('users.toggle');

    // Employees
    Route::resource('/employees', EmployeeAdminController::class)->except(['edit', 'update']);
    Route::post('/employees/{id}/toggle', [EmployeeAdminController::class, 'toggle'])->name('employees.toggle');

    // Analytics
    Route::get('/analytics', [AnalyticsAdminController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/process', [AnalyticsAdminController::class, 'processNow'])->name('analytics.process');

    // Reports
    Route::get('/reports', [ReportAdminController::class, 'index'])->name('reports.index');
    Route::post('/reports/generate', [ReportAdminController::class, 'generate'])->name('reports.generate');
    Route::get('/reports/{id}/download', [ReportAdminController::class, 'download'])->name('reports.download');

    // Notifications
    Route::get('/notifications', [NotificationAdminController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/broadcast', [NotificationAdminController::class, 'broadcast'])->name('notifications.broadcast');

    // Settings
    Route::get('/settings', [SettingAdminController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingAdminController::class, 'update'])->name('settings.update');

    // Roles & permissions (super_admin only)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/roles', [RoleAdminController::class, 'index'])->name('roles.index');
        Route::get('/roles/{id}/edit', [RoleAdminController::class, 'edit'])->name('roles.edit');
        Route::post('/roles/{id}', [RoleAdminController::class, 'update'])->name('roles.update');
    });

    // Audit logs (super_admin only)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/audit-logs', [AuditLogAdminController::class, 'index'])->name('audit-logs.index');
    });

    // Wards
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::resource('/wards', WardAdminController::class)->except(['show']);
    });

    // Escalation rules
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::resource('/escalation-rules', EscalationRuleAdminController::class)->except(['show']);
    });

    // Chief Officer dashboards
    Route::prefix('chief-officer')->name('chief-officer.')->middleware('role:chief_officer,super_admin')->group(function () {
        Route::get('/dashboard', [ChiefOfficerController::class, 'dashboard'])->name('dashboard');
        Route::get('/pending', [ChiefOfficerController::class, 'pending'])->name('pending');
        Route::get('/overdue', [ChiefOfficerController::class, 'overdue'])->name('overdue');
        Route::post('/complaints/{id}/escalate', [ChiefOfficerController::class, 'escalate'])->name('escalate');
        Route::post('/complaints/{id}/transfer', [ChiefOfficerController::class, 'transfer'])->name('transfer');
        Route::get('/officer-performance', [ChiefOfficerController::class, 'officerPerformance'])->name('officer-performance');
        Route::get('/citizen-feedback', [ChiefOfficerController::class, 'citizenFeedback'])->name('citizen-feedback');
        Route::get('/heatmap', [ChiefOfficerController::class, 'heatmap'])->name('heatmap');
        Route::get('/heatmap-data', [ChiefOfficerController::class, 'heatmapData'])->name('heatmap-data');
        Route::get('/monthly-reports', [ChiefOfficerController::class, 'monthlyReports'])->name('monthly-reports');
        Route::post('/complaints/{id}/approve-closure', [ChiefOfficerController::class, 'approveClosure'])->name('approve-closure');
        Route::post('/export', [ChiefOfficerController::class, 'export'])->name('export');
    });

    // Department Head dashboards
    Route::prefix('department-head')->name('department-head.')->middleware('role:department_head,super_admin')->group(function () {
        Route::get('/', [DepartmentHeadController::class, 'index'])->name('index');
        Route::post('/complaints/{id}/assign', [DepartmentHeadController::class, 'assign'])->name('assign');
        Route::post('/complaints/{id}/priority', [DepartmentHeadController::class, 'priority'])->name('priority');
        Route::post('/complaints/{id}/deadline', [DepartmentHeadController::class, 'deadline'])->name('deadline');
        Route::get('/monitor-staff', [DepartmentHeadController::class, 'monitorStaff'])->name('monitor-staff');
        Route::post('/complaints/{id}/approve-completion', [DepartmentHeadController::class, 'approveCompletion'])->name('approve-completion');
        Route::get('/report', [DepartmentHeadController::class, 'report'])->name('report');
    });

    // Field Officer dashboards
    Route::prefix('field-officer')->name('field-officer.')->middleware('role:field_officer,super_admin')->group(function () {
        Route::get('/', [FieldOfficerController::class, 'index'])->name('index');
        Route::get('/{id}', [FieldOfficerController::class, 'show'])->name('show');
        Route::post('/{id}/upload-before', [FieldOfficerController::class, 'uploadBefore'])->name('upload-before');
        Route::post('/{id}/upload-after', [FieldOfficerController::class, 'uploadAfter'])->name('upload-after');
        Route::post('/{id}/progress', [FieldOfficerController::class, 'progress'])->name('progress');
        Route::post('/{id}/remark', [FieldOfficerController::class, 'remark'])->name('remark');
        Route::post('/{id}/complete', [FieldOfficerController::class, 'complete'])->name('complete');
        Route::post('/{id}/request-material', [FieldOfficerController::class, 'requestMaterial'])->name('request-material');
    });

    // Ward Officer dashboards
    Route::prefix('ward-officer')->name('ward-officer.')->middleware('role:ward_officer,super_admin')->group(function () {
        Route::get('/', [WardOfficerController::class, 'index'])->name('index');
        Route::get('/stats', [WardOfficerController::class, 'stats'])->name('stats');
        Route::post('/complaints/{id}/assign-department', [WardOfficerController::class, 'assignToDepartment'])->name('assign-department');
        Route::get('/report', [WardOfficerController::class, 'report'])->name('report');
    });

    // Mayor dashboards (read-only)
    Route::prefix('mayor')->name('mayor.')->middleware('role:mayor,super_admin')->group(function () {
        Route::get('/dashboard', [MayorController::class, 'dashboard'])->name('dashboard');
        Route::get('/department-performance', [MayorController::class, 'departmentPerformance'])->name('department-performance');
        Route::get('/ward-comparison', [MayorController::class, 'wardComparison'])->name('ward-comparison');
        Route::get('/monthly-reports', [MayorController::class, 'monthlyReports'])->name('monthly-reports');
        Route::get('/citizen-satisfaction', [MayorController::class, 'citizenSatisfaction'])->name('citizen-satisfaction');
        Route::get('/top-officers', [MayorController::class, 'topOfficers'])->name('top-officers');
    });

    // CEO Meeting slot management
    Route::prefix('meetings')->name('meetings.')->middleware('role:chief_officer,super_admin')->group(function () {
        Route::get('/', [MeetingSlotAdminController::class, 'index'])->name('index');
        Route::post('/', [MeetingSlotAdminController::class, 'store'])->name('store');
        Route::delete('/{id}', [MeetingSlotAdminController::class, 'destroy'])->name('destroy');
        Route::get('/bookings', [MeetingSlotAdminController::class, 'bookings'])->name('bookings');
    });
});
