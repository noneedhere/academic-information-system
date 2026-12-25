<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveRequestType;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AttendanceAlertNotification;
use App\Notifications\BillReminderNotification;
use App\Notifications\LeaveRequestStatusNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseTwoFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $student;

    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $adminRoleId = Role::where('slug', Role::HEAD_ADMIN)->value('id');
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');
        $studentRoleId = Role::where('slug', Role::STUDENT)->value('id');

        $this->admin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Admin Phase2',
            'username' => 'admin_p2',
            'email' => 'admin.p2@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacher = User::create([
            'role_id' => $teacherRoleId,
            'name' => 'Teacher Phase2',
            'username' => 'teacher_p2',
            'email' => 'teacher.p2@test.local',
            'password' => bcrypt('password'),
        ]);

        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $this->teacher->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->student = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classroom->id,
            'name' => 'Student Phase2',
            'username' => 'student_p2',
            'email' => 'student.p2@test.local',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_student_can_submit_leave_request_and_teacher_approval_syncs_attendance(): void
    {
        Storage::fake('public');
        Notification::fake();

        $attachment = UploadedFile::fake()->create('medical-note.pdf', 120, 'application/pdf');
        $date = today()->toDateString();

        // Student submits sick leave request with attachment
        $this->actingAs($this->student)
            ->post(route('student.leave-requests.store'), [
                'date' => $date,
                'type' => LeaveRequestType::Sick->value,
                'reason' => 'High fever with medical certificate from clinic.',
                'attachment' => $attachment,
            ])
            ->assertRedirect(route('student.leave-requests.index'));

        $leaveRequest = LeaveRequest::firstOrFail();
        $this->assertSame(LeaveRequestStatus::Pending, $leaveRequest->status);
        $this->assertNotNull($leaveRequest->attachment_path);
        Storage::disk('public')->assertExists($leaveRequest->attachment_path);

        // Homeroom teacher receives notification
        Notification::assertSentTo($this->teacher, LeaveRequestStatusNotification::class);

        // Duplicate submission for the same date is blocked
        $this->actingAs($this->student)
            ->post(route('student.leave-requests.store'), [
                'date' => $date,
                'type' => LeaveRequestType::Permission->value,
                'reason' => 'Duplicate request on same date.',
            ])
            ->assertSessionHasErrors('date');

        // Teacher approves leave request -> attendance is automatically created/synced
        $this->actingAs($this->teacher)
            ->patch(route('leave-requests.review', $leaveRequest), [
                'decision' => 'approve',
                'review_notes' => 'Get well soon.',
            ])
            ->assertRedirect();

        $leaveRequest->refresh();
        $this->assertSame(LeaveRequestStatus::Approved, $leaveRequest->status);
        $this->assertSame($this->teacher->id, $leaveRequest->reviewed_by);

        $syncedAttendance = Attendance::where('student_id', $this->student->id)
            ->whereDate('date', $date)
            ->firstOrFail();
        $this->assertSame($this->teacher->id, $syncedAttendance->teacher_id);
        $this->assertSame(AttendanceStatus::Sick, $syncedAttendance->status);

        // Student notified about approval & audit log recorded
        Notification::assertSentTo($this->student, LeaveRequestStatusNotification::class);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'leave_request.approved',
            'user_id' => $this->teacher->id,
        ]);
    }

    public function test_student_can_cancel_own_pending_request_and_teacher_can_reject_request(): void
    {
        $pending = LeaveRequest::create([
            'student_id' => $this->student->id,
            'date' => today()->addDay()->toDateString(),
            'type' => LeaveRequestType::Permission,
            'reason' => 'Family travel',
            'status' => LeaveRequestStatus::Pending,
        ]);

        $this->actingAs($this->student)
            ->delete(route('student.leave-requests.destroy', $pending))
            ->assertRedirect(route('student.leave-requests.index'));

        $this->assertDatabaseMissing('leave_requests', ['id' => $pending->id]);

        $second = LeaveRequest::create([
            'student_id' => $this->student->id,
            'date' => today()->addDays(2)->toDateString(),
            'type' => LeaveRequestType::Permission,
            'reason' => 'Unclear reason',
            'status' => LeaveRequestStatus::Pending,
        ]);

        $this->actingAs($this->teacher)
            ->patch(route('leave-requests.review', $second), [
                'decision' => 'reject',
                'review_notes' => 'Please attach parent letter.',
            ])
            ->assertRedirect();

        $this->assertSame(LeaveRequestStatus::Rejected, $second->fresh()->status);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_notifications_flow_end_to_end_for_attendance_billing_and_read_endpoints(): void
    {
        // Recording Absent attendance triggers database notification for student
        $this->actingAs($this->teacher)
            ->post(route('attendance.store'), [
                'date' => today()->toDateString(),
                'attendances' => [
                    [
                        'student_id' => $this->student->id,
                        'status' => AttendanceStatus::Absent->value,
                        'notes' => 'Skipped morning class',
                    ],
                ],
            ])
            ->assertRedirect(route('attendance.index'));

        $this->assertSame(1, $this->student->unreadNotifications()->count());

        // Creating a bill also notifies the student
        $this->actingAs($this->admin)
            ->post(route('admin.bills.store'), [
                'student_id' => $this->student->id,
                'title' => 'SPP Maret 2027',
                'amount' => 750000,
                'due_date' => today()->addDays(10)->toDateString(),
                'status' => BillStatus::Unpaid->value,
            ])
            ->assertRedirect(route('admin.bills.index'));

        $this->assertSame(2, $this->student->unreadNotifications()->count());

        // Real-time polling JSON endpoint returns exact unread count
        $this->actingAs($this->student)
            ->getJson(route('notifications.unread-count'))
            ->assertOk()
            ->assertJson(['unread_count' => 2]);

        // Notification center renders notifications
        $this->actingAs($this->student)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Attendance Marked: Absent')
            ->assertSee('New Bill Assigned: SPP Maret 2027');

        // Mark single notification as read redirects to action URL
        $firstNotification = $this->student->unreadNotifications()->first();
        $this->actingAs($this->student)
            ->patch(route('notifications.read', $firstNotification->id))
            ->assertRedirect();

        $this->assertSame(1, $this->student->unreadNotifications()->count());

        // Mark all as read clears remaining unread notifications
        $this->actingAs($this->student)
            ->patch(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $this->student->unreadNotifications()->count());
    }

    public function test_bill_reminder_artisan_command_dispatches_due_soon_and_overdue_without_same_day_duplicates(): void
    {
        $overdueBill = Bill::create([
            'student_id' => $this->student->id,
            'title' => 'Overdue Tuition',
            'amount' => 750000,
            'due_date' => today()->subDays(5)->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        $dueSoonBill = Bill::create([
            'student_id' => $this->student->id,
            'title' => 'Due Tomorrow Tuition',
            'amount' => 750000,
            'due_date' => today()->addDay()->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        // Paid bill should NOT trigger reminders
        Bill::create([
            'student_id' => $this->student->id,
            'title' => 'Already Paid',
            'amount' => 500000,
            'due_date' => today()->subDays(10)->toDateString(),
            'status' => BillStatus::Paid->value,
        ]);

        $this->artisan('siakad:send-bill-reminders')
            ->expectsOutput('Dispatched 2 bill reminder notification(s).')
            ->assertExitCode(0);

        $this->assertSame(2, $this->student->unreadNotifications()->count());

        // Running the command a second time on the same day sends 0 duplicates
        $this->artisan('siakad:send-bill-reminders')
            ->expectsOutput('Dispatched 0 bill reminder notification(s).')
            ->assertExitCode(0);

        $this->assertSame(2, $this->student->unreadNotifications()->count());
    }

    public function test_early_warning_system_surfaces_attendance_and_overdue_risks_on_dashboards(): void
    {
        // Create 4 records: 1 present, 3 absent (25% rate & 3 recent absences -> high risk)
        for ($i = 1; $i <= 4; $i++) {
            Attendance::create([
                'student_id' => $this->student->id,
                'teacher_id' => $this->teacher->id,
                'date' => today()->subDays($i)->toDateString(),
                'time' => '07:30:00',
                'status' => $i === 1 ? AttendanceStatus::Present->value : AttendanceStatus::Absent->value,
            ]);
        }

        Bill::create([
            'student_id' => $this->student->id,
            'title' => 'SPP Menunggak',
            'amount' => 800000,
            'due_date' => today()->subDays(15)->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        // Admin dashboard shows both attendance risk and overdue billing alerts
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Early Warning: Attendance Risk')
            ->assertSee('Student Phase2')
            ->assertSee('Early Warning: Overdue Bills')
            ->assertSee('SPP Menunggak');

        // Teacher dashboard shows attendance risk alert for homeroom student
        $this->actingAs($this->teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Early Warning: Students Needing Attention')
            ->assertSee('Student Phase2');
    }

    public function test_audit_logs_track_sensitive_changes_and_are_admin_only(): void
    {
        $bill = Bill::create([
            'student_id' => $this->student->id,
            'title' => 'SPP Audit Test',
            'amount' => 500000,
            'due_date' => today()->addDays(7)->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        // Toggle bill status -> creates audit log
        $this->actingAs($this->admin)
            ->patch(route('admin.bills.toggle-status', $bill))
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'bill.status_toggled',
            'subject_id' => $bill->id,
        ]);

        // Non-admin blocked from viewing audit logs
        $this->actingAs($this->teacher)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();

        // Admin can view and filter audit logs
        $this->actingAs($this->admin)
            ->get(route('admin.audit-logs.index', ['action' => 'bill.status_toggled']))
            ->assertOk()
            ->assertSee('SPP Audit Test')
            ->assertSee('bill.status_toggled');
    }

    public function test_updating_attendance_to_absent_records_audit_log_and_notifies_student(): void
    {
        Notification::fake();

        $attendance = Attendance::create([
            'student_id' => $this->student->id,
            'teacher_id' => $this->teacher->id,
            'date' => today()->toDateString(),
            'time' => '07:30:00',
            'status' => AttendanceStatus::Present->value,
        ]);

        $this->actingAs($this->teacher)
            ->put(route('attendance.update', $attendance), [
                'status' => AttendanceStatus::Absent->value,
                'notes' => 'Left school without permission',
            ])
            ->assertRedirect(route('attendance.index'));

        Notification::assertSentTo($this->student, AttendanceAlertNotification::class);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->teacher->id,
            'action' => 'attendance.updated',
            'subject_id' => $attendance->id,
        ]);
    }

    public function test_bill_reminder_notification_is_queued_on_bulk_generation(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'classroom',
                'classroom_id' => $this->classroom->id,
                'title' => 'Uang Ujian 2027',
                'amount' => 250000,
                'due_date' => today()->addDays(14)->toDateString(),
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.bills.index'));

        Notification::assertSentTo($this->student, BillReminderNotification::class);
        $this->assertTrue(ActivityLog::where('action', 'bill.bulk_generated')->exists());
    }
}
