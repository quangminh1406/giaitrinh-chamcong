<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShiftCodeController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ExplanationController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RosterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

// Authenticated baseline (cho phep logout, 2FA challenge, doi MK lan dau, cai dat 2FA)
Route::middleware(['auth', 'active', 'idle.timeout'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/two-factor-challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorController::class, 'verifyChallenge'])->name('two-factor.verify');

    Route::get('/profile/password', [ProfileController::class, 'showPasswordForm'])->name('profile.password');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/profile/two-factor', [TwoFactorController::class, 'showSetup'])->name('profile.two-factor');
    Route::post('/profile/two-factor/confirm', [TwoFactorController::class, 'confirmSetup'])->name('profile.two-factor.confirm');
    Route::delete('/profile/two-factor', [TwoFactorController::class, 'disable'])->name('profile.two-factor.disable');
});

// Fully verified authenticated routes
Route::middleware(['auth', 'active', 'idle.timeout', 'password.changed', '2fa'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/roster', [RosterController::class, 'index'])->name('roster.index');

    // Giai trinh & Anh bang chung (co kiem tra Policy chong IDOR)
    Route::get('/my-explanations', [ExplanationController::class, 'myExplanations'])->name('explanations.mine');
    Route::get('/explanations/{explanation}', [ExplanationController::class, 'show'])->name('explanations.show');
    Route::post('/explanations', [ExplanationController::class, 'store'])->name('explanations.store');
    Route::post('/explanations/{explanation}/resubmit', [ExplanationController::class, 'resubmit'])->name('explanations.resubmit');
    Route::post('/explanations/{explanation}/withdraw', [ExplanationController::class, 'withdraw'])->name('explanations.withdraw');

    Route::get('/evidence/{evidence}', [EvidenceController::class, 'show'])->name('evidence.show');
    Route::get('/evidence/{evidence}/thumb', [EvidenceController::class, 'thumb'])->name('evidence.thumb');

    // Thong bao trong ung dung
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Bao cao & thong ke (Admin/HR xem toan bo; Nha hang xem pham vi duoc gan)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/notification-settings', [ProfileController::class, 'notificationSettings'])->name('profile.notifications');
    Route::post('/profile/notification-settings', [ProfileController::class, 'updateNotificationSettings'])->name('profile.notifications.update');

    // HR & Admin routes
    Route::middleware('role:admin,hr')->group(function () {
        // Xet duyet giai trinh & HR sua truc tiep
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/approvals/{explanation}', [ApprovalController::class, 'show'])->name('approvals.show');
        Route::post('/approvals/{explanation}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{explanation}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');
        Route::post('/approvals/bulk', [ApprovalController::class, 'bulk'])->name('approvals.bulk');
        Route::post('/roster/{record}/direct-edit', [ApprovalController::class, 'directEdit'])->name('roster.direct-edit');

        Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
        Route::post('/periods/upload', [PeriodController::class, 'upload'])->name('periods.upload');
        Route::get('/periods/batches/{batch}/preview', [PeriodController::class, 'preview'])->name('periods.preview');
        Route::get('/periods/batches/{batch}/errors', [PeriodController::class, 'downloadErrors'])->name('periods.batch.errors');
        Route::post('/periods/batches/{batch}/confirm', [PeriodController::class, 'confirm'])->name('periods.confirm');

        Route::get('/periods/{period}', [PeriodController::class, 'show'])->name('periods.show');
        Route::post('/periods/{period}/process-queue', [PeriodController::class, 'processQueued'])->name('periods.process-queue');
        Route::post('/periods/{period}/deadline', [PeriodController::class, 'updateDeadline'])->name('periods.deadline');
        Route::post('/periods/{period}/restaurants/{restaurant}/extend', [PeriodController::class, 'extendRestaurant'])->name('periods.restaurants.extend');
        Route::post('/periods/{period}/lock', [PeriodController::class, 'lock'])->name('periods.lock');
        Route::post('/periods/{period}/reopen', [PeriodController::class, 'reopen'])->name('periods.reopen');

        // Xuat Excel giu nguyen dinh dang goc
        Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
        Route::post('/periods/{period}/export-excel', [ExportController::class, 'exportPeriod'])->name('periods.export-excel');
        Route::get('/exports/{exportLog}/download', [ExportController::class, 'download'])->name('exports.download');

        Route::get('/admin/restaurants', [RestaurantController::class, 'index'])->name('admin.restaurants.index');
        Route::get('/admin/employees', [EmployeeController::class, 'index'])->name('admin.employees.index');
        Route::post('/admin/employees', [EmployeeController::class, 'store'])->name('admin.employees.store');
        Route::put('/admin/employees/{employee}', [EmployeeController::class, 'update'])->name('admin.employees.update');

        Route::get('/admin/shift-codes', [ShiftCodeController::class, 'index'])->name('admin.shift-codes.index');
        Route::post('/admin/shift-codes', [ShiftCodeController::class, 'store'])->name('admin.shift-codes.store');
        Route::put('/admin/shift-codes/{shiftCode}', [ShiftCodeController::class, 'update'])->name('admin.shift-codes.update');

        Route::get('/admin/audit', [AuditLogController::class, 'index'])->name('admin.audit.index');
    });

    // Admin only routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('/admin/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::post('/admin/users/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])->name('admin.users.reset-2fa');

        Route::post('/admin/restaurants', [RestaurantController::class, 'store'])->name('admin.restaurants.store');
        Route::put('/admin/restaurants/{restaurant}', [RestaurantController::class, 'update'])->name('admin.restaurants.update');

        Route::get('/admin/settings', [SettingsController::class, 'index'])->name('admin.settings.index');
        Route::post('/admin/settings', [SettingsController::class, 'update'])->name('admin.settings.update');

        Route::get('/admin/system-health', [SystemHealthController::class, 'index'])->name('admin.health.index');
        Route::post('/admin/system-health/failed-jobs/{uuid}/retry', [SystemHealthController::class, 'retryFailedJob'])->name('admin.health.jobs.retry');
        Route::delete('/admin/system-health/failed-jobs/{uuid}', [SystemHealthController::class, 'deleteFailedJob'])->name('admin.health.jobs.delete');
        Route::post('/admin/system-health/cache-clear', [SystemHealthController::class, 'clearAppCache'])->name('admin.health.cache-clear');
        Route::post('/admin/system-health/cleanup', [SystemHealthController::class, 'runCleanup'])->name('admin.health.cleanup');
    });
});
