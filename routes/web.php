<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BillController as AdminBillController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\LeaveRequestController as StudentLeaveRequestController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// Guest Routes (unauthenticated)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/', fn () => redirect()->route('login'));

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    // Self-registration disabled — only admins can create accounts.
    // Uncomment below to re-enable public registration.
    // Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    // Route::post('/register', [RegisterController::class, 'register']);
});

// =========================================================================
// Authenticated Routes (all roles)
// =========================================================================
Route::middleware('auth')->group(function () {
    // Logout
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Settings (password change)
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');

    // Notifications (all roles)
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::patch('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead'])->name('read');
    });

    // Leave Request Review (Teacher & Head Admin)
    Route::middleware('role:teacher,head_admin')->prefix('leave-requests')->name('leave-requests.')->group(function () {
        Route::get('/', [LeaveRequestController::class, 'index'])->name('index');
        Route::patch('/{leave_request}/review', [LeaveRequestController::class, 'review'])->name('review');
    });

    // =====================================================================
    // Teacher Routes
    // =====================================================================
    Route::middleware('role:teacher')->prefix('attendance')->name('attendance.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::get('/export/{format}', [AttendanceController::class, 'export'])
            ->whereIn('format', ['csv', 'pdf'])
            ->name('export');
        Route::get('/create', [AttendanceController::class, 'create'])->name('create');
        Route::post('/', [AttendanceController::class, 'store'])->name('store');
        Route::get('/{attendance}/edit', [AttendanceController::class, 'edit'])->name('edit');
        Route::put('/{attendance}', [AttendanceController::class, 'update'])->name('update');
    });

    // =====================================================================
    // Student Routes
    // =====================================================================
    Route::middleware('role:student')->group(function () {
        Route::get('/my-attendance', [StudentAttendanceController::class, 'index'])->name('student.attendance.index');
        Route::get('/bills', [BillController::class, 'index'])->name('bills.index');

        Route::prefix('my-leave-requests')->name('student.leave-requests.')->group(function () {
            Route::get('/', [StudentLeaveRequestController::class, 'index'])->name('index');
            Route::get('/create', [StudentLeaveRequestController::class, 'create'])->name('create');
            Route::post('/', [StudentLeaveRequestController::class, 'store'])->name('store');
            Route::delete('/{leave_request}', [StudentLeaveRequestController::class, 'destroy'])->name('destroy');
        });
    });

    // =====================================================================
    // Head Admin Routes
    // =====================================================================
    Route::middleware('role:head_admin')->prefix('admin')->name('admin.')->group(function () {
        // User Management
        Route::get('/users/import', [UserController::class, 'importForm'])->name('users.import');
        Route::get('/users/import/template', [UserController::class, 'downloadImportTemplate'])->name('users.import.template');
        Route::post('/users/import', [UserController::class, 'import'])->name('users.import.store');
        Route::resource('users', UserController::class)->except(['show']);

        // Academic Year Management
        Route::resource('academic-years', AcademicYearController::class)->except(['show']);
        Route::patch('/academic-years/{academic_year}/activate', [AcademicYearController::class, 'activate'])
            ->name('academic-years.activate');

        // Classroom Management
        Route::resource('classrooms', ClassroomController::class);
        Route::put('/classrooms/{classroom}/students', [ClassroomController::class, 'syncStudents'])
            ->name('classrooms.students.sync');

        // Attendance (read-only + exports)
        Route::get('/attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/export/{format}', [AdminAttendanceController::class, 'export'])
            ->whereIn('format', ['csv', 'pdf'])
            ->name('attendance.export');

        // Bill Management
        Route::get('/bills/bulk/create', [AdminBillController::class, 'createBulk'])
            ->name('bills.bulk.create');
        Route::post('/bills/bulk', [AdminBillController::class, 'storeBulk'])
            ->name('bills.bulk.store');
        Route::get('/bills/export/{format}', [AdminBillController::class, 'export'])
            ->whereIn('format', ['csv', 'pdf'])
            ->name('bills.export');
        Route::resource('bills', AdminBillController::class)->except(['show']);
        Route::patch('/bills/{bill}/toggle-status', [AdminBillController::class, 'toggleStatus'])
            ->name('bills.toggle-status');

        // Audit Logs (read-only)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
