<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BillController as AdminBillController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\RecurringBillController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentPortalController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrAttendanceController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Student\AttendanceController as StudentAttendanceController;
use App\Http\Controllers\Student\LeaveRequestController as StudentLeaveRequestController;
use App\Http\Controllers\SubjectAttendanceController;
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

    // Announcements & Academic Calendar (all roles view; Admin & Teacher manage)
    Route::resource('announcements', AnnouncementController::class)->except(['show']);

    // Leave Request Review (Teacher & Head Admin)
    Route::middleware('role:teacher,head_admin')->prefix('leave-requests')->name('leave-requests.')->group(function () {
        Route::get('/', [LeaveRequestController::class, 'index'])->name('index');
        Route::patch('/{leave_request}/review', [LeaveRequestController::class, 'review'])->name('review');
    });

    // Shared Schedule Viewer (Teacher & Student)
    Route::middleware('role:teacher,student')->get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');

    // Per-Subject Session Attendance (Teacher & Head Admin)
    Route::middleware('role:teacher,head_admin')->group(function () {
        Route::get('/schedules/{schedule}/attendance', [SubjectAttendanceController::class, 'create'])->name('subject-attendance.create');
        Route::post('/schedules/{schedule}/attendance', [SubjectAttendanceController::class, 'store'])->name('subject-attendance.store');
    });

    // Learning Materials LMS (Student views classroom materials; Teacher & Head Admin manage)
    Route::middleware('role:teacher,student,head_admin')->get('/materials', [MaterialController::class, 'index'])->name('materials.index');
    Route::middleware('role:teacher,head_admin')->group(function () {
        Route::get('/materials/create', [MaterialController::class, 'create'])->name('materials.create');
        Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
        Route::delete('/materials/{material}', [MaterialController::class, 'destroy'])->name('materials.destroy');
    });

    // Digital Assignments LMS (Teacher & Head Admin management + grading)
    Route::middleware('role:teacher,head_admin')->group(function () {
        Route::get('/assignments', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/assignments/create', [AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/assignments', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
        Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
        Route::patch('/assignment-submissions/{submission}/grade', [AssignmentController::class, 'grade'])->name('assignments.submissions.grade');
    });

    // Online Payments & Official PDF Receipt (Student & Parent can pay; Admin can also download receipts)
    Route::middleware('role:student,parent')->group(function () {
        Route::get('/bills/{bill}/pay', [PaymentController::class, 'create'])->name('bills.pay.create');
        Route::post('/bills/{bill}/pay', [PaymentController::class, 'store'])->name('bills.pay.store');
    });
    Route::get('/bills/{bill}/receipt', [PaymentController::class, 'downloadReceipt'])->name('bills.receipt');

    // Official E-Report Card PDF Download (Student, Parent, Teacher, Head Admin — authorized in controller)
    Route::get('/students/{student}/report-card', [GradeController::class, 'downloadReportCard'])->name('report-card.download');

    // =====================================================================
    // Teacher Routes
    // =====================================================================
    Route::middleware('role:teacher')->group(function () {
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::get('/export/{format}', [AttendanceController::class, 'export'])
                ->whereIn('format', ['csv', 'pdf'])
                ->name('export');
            Route::get('/create', [AttendanceController::class, 'create'])->name('create');
            Route::post('/', [AttendanceController::class, 'store'])->name('store');

            // Live QR Code Attendance Sessions
            Route::get('/qr', [QrAttendanceController::class, 'index'])->name('qr.index');
            Route::post('/qr', [QrAttendanceController::class, 'store'])->name('qr.store');
            Route::get('/qr/{session}', [QrAttendanceController::class, 'show'])->name('qr.show');
            Route::get('/qr/{session}/live', [QrAttendanceController::class, 'live'])->name('qr.live');
            Route::patch('/qr/{session}/close', [QrAttendanceController::class, 'close'])->name('qr.close');

            Route::get('/{attendance}/edit', [AttendanceController::class, 'edit'])->name('edit');
            Route::put('/{attendance}', [AttendanceController::class, 'update'])->name('update');
        });

        // Gradebook (Teacher bulk grade entry)
        Route::get('/grades', [GradeController::class, 'index'])->name('grades.index');
        Route::post('/grades', [GradeController::class, 'store'])->name('grades.store');
    });

    // =====================================================================
    // Student Routes
    // =====================================================================
    Route::middleware('role:student')->group(function () {
        Route::get('/my-attendance', [StudentAttendanceController::class, 'index'])->name('student.attendance.index');
        Route::get('/my-subject-attendance', [SubjectAttendanceController::class, 'studentIndex'])->name('student.subject-attendance.index');
        Route::get('/attendance/qr-checkin', [QrAttendanceController::class, 'studentForm'])->name('student.qr-checkin.form');
        Route::post('/attendance/qr-checkin', [QrAttendanceController::class, 'studentCheckIn'])->name('student.qr-checkin.submit');
        Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
        Route::get('/my-grades', [GradeController::class, 'studentIndex'])->name('student.grades.index');
        Route::get('/my-assignments', [AssignmentController::class, 'studentIndex'])->name('student.assignments.index');
        Route::get('/my-assignments/{assignment}', [AssignmentController::class, 'studentShow'])->name('student.assignments.show');
        Route::post('/my-assignments/{assignment}/submit', [AssignmentController::class, 'submit'])->name('student.assignments.submit');

        Route::prefix('my-leave-requests')->name('student.leave-requests.')->group(function () {
            Route::get('/', [StudentLeaveRequestController::class, 'index'])->name('index');
            Route::get('/create', [StudentLeaveRequestController::class, 'create'])->name('create');
            Route::post('/', [StudentLeaveRequestController::class, 'store'])->name('store');
            Route::delete('/{leave_request}', [StudentLeaveRequestController::class, 'destroy'])->name('destroy');
        });
    });

    // =====================================================================
    // Parent / Guardian Portal Routes
    // =====================================================================
    Route::middleware('role:parent')->prefix('parent')->name('parent.')->group(function () {
        Route::get('/children/{student}/attendance', [ParentPortalController::class, 'attendance'])->name('children.attendance');
        Route::get('/children/{student}/bills', [ParentPortalController::class, 'bills'])->name('children.bills');
        Route::get('/children/{student}/grades', [ParentPortalController::class, 'grades'])->name('children.grades');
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

        // Payment Verification Queue
        Route::get('/payments', [PaymentVerificationController::class, 'index'])->name('payments.index');
        Route::patch('/payments/{payment}/review', [PaymentVerificationController::class, 'review'])->name('payments.review');

        // Recurring Monthly SPP Templates
        Route::get('/recurring-bills', [RecurringBillController::class, 'index'])->name('recurring-bills.index');
        Route::get('/recurring-bills/create', [RecurringBillController::class, 'create'])->name('recurring-bills.create');
        Route::post('/recurring-bills', [RecurringBillController::class, 'store'])->name('recurring-bills.store');
        Route::patch('/recurring-bills/{recurring_bill}/toggle', [RecurringBillController::class, 'toggle'])->name('recurring-bills.toggle');
        Route::post('/recurring-bills/{recurring_bill}/run', [RecurringBillController::class, 'runNow'])->name('recurring-bills.run');
        Route::delete('/recurring-bills/{recurring_bill}', [RecurringBillController::class, 'destroy'])->name('recurring-bills.destroy');

        // Subjects & Schedules Management
        Route::resource('subjects', SubjectController::class)->except(['show']);
        Route::resource('schedules', AdminScheduleController::class)->except(['show']);

        // Audit Logs (read-only)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
