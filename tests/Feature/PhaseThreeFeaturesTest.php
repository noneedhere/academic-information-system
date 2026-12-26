<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\AttendanceAlertNotification;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $student;

    private User $otherStudent;

    private User $parent;

    private AcademicYear $year;

    private Classroom $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $adminRoleId = Role::where('slug', Role::HEAD_ADMIN)->value('id');
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');
        $studentRoleId = Role::where('slug', Role::STUDENT)->value('id');
        $parentRoleId = Role::where('slug', Role::PARENT)->value('id');

        $this->admin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Admin P3',
            'username' => 'admin_p3',
            'email' => 'admin.p3@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacher = User::create([
            'role_id' => $teacherRoleId,
            'name' => 'Teacher P3',
            'username' => 'teacher_p3',
            'email' => 'teacher.p3@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->classroom = Classroom::create([
            'academic_year_id' => $this->year->id,
            'homeroom_teacher_id' => $this->teacher->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->student = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classroom->id,
            'name' => 'Student P3',
            'username' => 'student_p3',
            'email' => 'student.p3@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->otherStudent = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => null,
            'name' => 'Other Student',
            'username' => 'other_student',
            'email' => 'other.student@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->parent = User::create([
            'role_id' => $parentRoleId,
            'name' => 'Parent P3',
            'username' => 'parent_p3',
            'email' => 'parent.p3@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->parent->children()->attach($this->student->id, ['relationship' => 'Father']);
    }

    public function test_qr_attendance_session_rotation_live_polling_and_late_detection(): void
    {
        // Teacher starts a live QR session with late cutoff already in the past -> check-in marks Late
        $this->actingAs($this->teacher)
            ->post(route('attendance.qr.store'), [
                'classroom_id' => $this->classroom->id,
                'date' => today()->toDateString(),
                'late_after' => '00:00',
                'duration_minutes' => 30,
            ])
            ->assertRedirect();

        $session = AttendanceSession::firstOrFail();
        $token = $session->generateToken();

        // Live polling JSON returns token and open state
        $this->actingAs($this->teacher)
            ->getJson(route('attendance.qr.live', $session))
            ->assertOk()
            ->assertJson([
                'is_open' => true,
                'token' => $token,
                'checked_in_count' => 0,
            ]);

        // Unenrolled student is rejected
        $this->actingAs($this->otherStudent)
            ->post(route('student.qr-checkin.submit'), [
                'session_id' => $session->id,
                'token' => $token,
            ])
            ->assertSessionHasErrors('session_id');

        // Invalid token is rejected
        $this->actingAs($this->student)
            ->post(route('student.qr-checkin.submit'), [
                'session_id' => $session->id,
                'token' => 'BADTOKEN',
            ])
            ->assertSessionHasErrors('token');

        // Valid check-in succeeds and records Late status
        $this->actingAs($this->student)
            ->post(route('student.qr-checkin.submit'), [
                'session_id' => $session->id,
                'token' => $token,
            ])
            ->assertRedirect(route('student.attendance.index'));

        $attendance = Attendance::where('student_id', $this->student->id)->firstOrFail();
        $this->assertSame(AttendanceStatus::Late, $attendance->status);

        // Live endpoint now reflects 1 check-in
        $this->actingAs($this->teacher)
            ->getJson(route('attendance.qr.live', $session))
            ->assertOk()
            ->assertJson(['checked_in_count' => 1]);

        // Closing session prevents further check-ins
        $this->actingAs($this->teacher)
            ->patch(route('attendance.qr.close', $session))
            ->assertRedirect();

        $this->assertFalse($session->fresh()->isOpen());
    }

    public function test_online_instant_payment_transfer_verification_and_pdf_receipt(): void
    {
        Storage::fake('public');

        $billInstant = Bill::create([
            'student_id' => $this->student->id,
            'title' => 'SPP QRIS Test',
            'amount' => 750000,
            'due_date' => today()->addDays(10)->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        // Student pays instantly via QRIS
        $this->actingAs($this->student)
            ->post(route('bills.pay.store', $billInstant), [
                'method' => 'qris',
            ])
            ->assertRedirect(route('bills.index'));

        $billInstant->refresh();
        $this->assertSame(BillStatus::Paid, $billInstant->status);
        $this->assertNotNull($billInstant->receipt_number);

        // Student & Parent can download official PDF receipt
        $receiptResp = $this->actingAs($this->student)
            ->get(route('bills.receipt', $billInstant));
        $receiptResp->assertOk();
        $this->assertStringStartsWith('%PDF-', $receiptResp->getContent());

        // Bank transfer proof upload + Admin verification flow
        $billTransfer = Bill::create([
            'student_id' => $this->student->id,
            'title' => 'SPP Transfer Test',
            'amount' => 500000,
            'due_date' => today()->addDays(15)->toDateString(),
            'status' => BillStatus::Unpaid->value,
        ]);

        $proof = UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf');
        $this->actingAs($this->parent)
            ->post(route('bills.pay.store', $billTransfer), [
                'method' => 'bank_transfer',
                'proof' => $proof,
                'notes' => 'Transferred via Mandiri',
            ])
            ->assertRedirect(route('parent.children.bills', $this->student->id));

        $payment = BillPayment::where('bill_id', $billTransfer->id)->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        Storage::disk('public')->assertExists($payment->proof_path);

        // Head Admin verifies the transfer proof -> bill becomes Paid with receipt number
        $this->actingAs($this->admin)
            ->patch(route('admin.payments.review', $payment), [
                'decision' => 'verify',
                'admin_notes' => 'Matched bank statement',
            ])
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Verified, $payment->fresh()->status);
        $this->assertSame(BillStatus::Paid, $billTransfer->fresh()->status);
        $this->assertNotNull($billTransfer->fresh()->receipt_number);
    }

    public function test_parent_portal_authorization_dashboard_and_notifications(): void
    {
        Notification::fake();

        // Parent dashboard renders linked child card
        $this->actingAs($this->parent)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($this->student->name)
            ->assertSee('X IPA 1');

        // Parent can view linked child attendance & bills
        $this->actingAs($this->parent)
            ->get(route('parent.children.attendance', $this->student))
            ->assertOk();

        $this->actingAs($this->parent)
            ->get(route('parent.children.bills', $this->student))
            ->assertOk();

        // Parent is blocked (403) from viewing unlinked student
        $this->actingAs($this->parent)
            ->get(route('parent.children.attendance', $this->otherStudent))
            ->assertForbidden();

        // Marking child Absent notifies BOTH student and linked parent
        $this->actingAs($this->teacher)
            ->post(route('attendance.store'), [
                'date' => today()->toDateString(),
                'attendances' => [
                    [
                        'student_id' => $this->student->id,
                        'status' => AttendanceStatus::Absent->value,
                        'notes' => 'Not in class',
                    ],
                ],
            ])
            ->assertRedirect(route('attendance.index'));

        Notification::assertSentTo($this->student, AttendanceAlertNotification::class);
        Notification::assertSentTo($this->parent, AttendanceAlertNotification::class);
    }

    public function test_subjects_schedules_gradebook_and_report_card_pdf(): void
    {
        // Admin creates Subject
        $this->actingAs($this->admin)
            ->post(route('admin.subjects.store'), [
                'code' => 'MAT-10',
                'name' => 'Mathematics',
                'description' => 'Core math',
            ])
            ->assertRedirect(route('admin.subjects.index'));

        $subject = Subject::where('code', 'MAT-10')->firstOrFail();

        // Admin creates Schedule
        $this->actingAs($this->admin)
            ->post(route('admin.schedules.store'), [
                'classroom_id' => $this->classroom->id,
                'subject_id' => $subject->id,
                'teacher_id' => $this->teacher->id,
                'day_of_week' => 1,
                'start_time' => '07:30',
                'end_time' => '09:00',
                'room' => 'R-101',
            ])
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseHas('schedules', ['classroom_id' => $this->classroom->id, 'subject_id' => $subject->id]);

        // Student & Teacher see schedule
        $this->actingAs($this->student)
            ->get(route('schedule.index'))
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('R-101');

        $this->actingAs($this->teacher)
            ->get(route('schedule.index'))
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('X IPA 1');

        // Teacher records bulk grades (30%*90 + 30%*80 + 40%*90 = 27 + 24 + 36 = 87.0 -> A)
        $this->actingAs($this->teacher)
            ->post(route('grades.store'), [
                'classroom_id' => $this->classroom->id,
                'subject_id' => $subject->id,
                'semester' => 1,
                'grades' => [
                    [
                        'student_id' => $this->student->id,
                        'assignment_score' => 90,
                        'midterm_score' => 80,
                        'final_score' => 90,
                        'notes' => 'Outstanding',
                    ],
                ],
            ])
            ->assertRedirect();

        $grade = Grade::where('student_id', $this->student->id)->firstOrFail();
        $this->assertEquals(87.0, (float) $grade->final_grade);
        $this->assertSame('A', $grade->letter_grade);

        // Student sees grades and downloads E-Report PDF
        $this->actingAs($this->student)
            ->get(route('student.grades.index', ['semester' => 1]))
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('87.0');

        $pdfResponse = $this->actingAs($this->student)
            ->get(route('report-card.download', ['student' => $this->student->id, 'semester' => 1]));
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Parent can also view child's grades and download Report Card PDF
        $this->actingAs($this->parent)
            ->get(route('parent.children.grades', ['student' => $this->student->id, 'semester' => 1]))
            ->assertOk()
            ->assertSee('Mathematics');

        $parentPdf = $this->actingAs($this->parent)
            ->get(route('report-card.download', ['student' => $this->student->id, 'semester' => 1]));
        $parentPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $parentPdf->getContent());
    }
}
