<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ComplaintAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\EmployeeAdminController;
use App\Http\Controllers\Admin\AnalyticsAdminController;
use App\Http\Controllers\Admin\SettingAdminController;
use App\Http\Controllers\Admin\ReportAdminController;
use App\Http\Controllers\Admin\NotificationAdminController;
use App\Http\Controllers\Admin\AuthAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect('/admin'));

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
});
