<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\MeetingController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

// Public API routes
Route::prefix('v1')->group(function () {
    // Auth
    Route::post('/auth/send-otp', [AuthController::class, 'sendOtp']);
    Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/auth/admin-login', [AuthController::class, 'adminLogin']);

    // Public settings
    Route::get('/settings/public', [SettingController::class, 'publicSettings']);

    // Track complaint publicly
    Route::post('/complaints/track', [ComplaintController::class, 'track']);

    // Divisions and categories (public)
    Route::get('/divisions', [ComplaintController::class, 'getDivisions']);
    Route::get('/categories', [ComplaintController::class, 'getCategories']);
    Route::get('/reports/{id}/download', [ReportController::class, 'download'])->name('reports.download');

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth
        Route::get('/auth/profile', [AuthController::class, 'profile']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Complaints
        Route::get('/complaints', [ComplaintController::class, 'index']);
        Route::post('/complaints', [ComplaintController::class, 'store']);
        Route::get('/complaints/{id}', [ComplaintController::class, 'show']);
        Route::post('/complaints/{id}/status', [ComplaintController::class, 'updateStatus']);
        Route::post('/complaints/{id}/assign', [ComplaintController::class, 'assignEmployee']);
        Route::post('/complaints/{id}/rate', [ComplaintController::class, 'rate']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/device', [NotificationController::class, 'registerDevice']);

        // Analytics (all authenticated users — controller filters by role)
        Route::get('/analytics/dashboard', [AnalyticsController::class, 'dashboard']);
        Route::get('/analytics/daily', [AnalyticsController::class, 'daily']);
        Route::get('/analytics/weekly', [AnalyticsController::class, 'weekly']);
        Route::get('/analytics/monthly', [AnalyticsController::class, 'monthly']);

        // AI-assisted complaint categorization
        Route::post('/ai/suggest', [AiController::class, 'suggest']);

        // Multilingual chatbot: track or file complaints via conversation
        Route::post('/chatbot/message', [ChatbotController::class, 'message']);

        // CEO meeting slot booking
        Route::get('/meetings/slots', [MeetingController::class, 'slots']);
        Route::post('/meetings/slots/{id}/book', [MeetingController::class, 'book']);
        Route::get('/meetings/my-bookings', [MeetingController::class, 'myBookings']);
        Route::post('/meetings/bookings/{id}/cancel', [MeetingController::class, 'cancelBooking']);

        // Reports (admin only)
        Route::middleware('role:admin,super_admin')->group(function () {
            Route::get('/reports', [ReportController::class, 'index']);
            Route::post('/reports', [ReportController::class, 'generate']);
            Route::get('/reports/{id}', [ReportController::class, 'show']);
        });

        // Settings (admin only)
        Route::middleware('role:admin,super_admin')->group(function () {
            Route::get('/settings', [SettingController::class, 'index']);
            Route::put('/settings', [SettingController::class, 'update']);
        });
    });
});
