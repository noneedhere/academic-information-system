<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\Material;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\SubjectAttendance;
use App\Models\User;
use App\Notifications\AssignmentActivityNotification;
use App\Services\AssignmentService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseFourFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $otherTeacher;

    private User $student;

    private User $otherClassStudent;

    private AcademicYear $year;

    private Classroom $classroomA;

    private Classroom $classroomB;

    private Subject $math;

    private Schedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $adminRoleId = Role::where('slug', Role::HEAD_ADMIN)->value('id');
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');
        $studentRoleId = Role::where('slug', Role::STUDENT)->value('id');

        $this->admin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Admin P4',
            'username' => 'admin_p4',
            'email' => 'admin.p4@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacher = User::create([
            'role_id' => $teacherRoleId,
            'name' => 'Teacher P4',
            'username' => 'teacher_p4',
            'email' => 'teacher.p4@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->otherTeacher = User::create([
            'role_id' => $teacherRoleId,
            'name' => 'Other Teacher P4',
            'username' => 'other_teacher_p4',
            'email' => 'other.teacher.p4@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->classroomA = Classroom::create([
            'academic_year_id' => $this->year->id,
            'name' => 'X IPA 1',
            'grade_level' => 10,
            'homeroom_teacher_id' => $this->teacher->id,
        ]);

        $this->classroomB = Classroom::create([
            'academic_year_id' => $this->year->id,
            'name' => 'X IPA 2',
            'grade_level' => 10,
            'homeroom_teacher_id' => $this->otherTeacher->id,
        ]);

        $this->student = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classroomA->id,
            'name' => 'Student Alpha',
            'username' => 'student_alpha',
            'email' => 'student.alpha@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->otherClassStudent = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classroomB->id,
            'name' => 'Student Beta',
            'username' => 'student_beta',
            'email' => 'student.beta@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->math = Subject::create([
            'code' => 'MAT-10',
            'name' => 'Mathematics',
            'description' => 'Algebra and Geometry',
        ]);

        $this->schedule = Schedule::create([
            'classroom_id' => $this->classroomA->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->teacher->id,
            'day_of_week' => 1,
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'room' => 'R-101',
        ]);
    }

    public function test_teacher_can_record_and_update_per_subject_attendance_and_student_can_view_breakdown(): void
    {
        $date = '2026-12-27';

        // Another teacher cannot take attendance for this schedule slot
        $this->actingAs($this->otherTeacher)
            ->get(route('subject-attendance.create', $this->schedule))
            ->assertForbidden();

        // Assigned teacher opens form and records attendance
        $this->actingAs($this->teacher)
            ->get(route('subject-attendance.create', ['schedule' => $this->schedule->id, 'date' => $date]))
            ->assertOk()
            ->assertSee('Student Alpha');

        $this->actingAs($this->teacher)
            ->post(route('subject-attendance.store', $this->schedule), [
                'date' => $date,
                'attendances' => [
                    [
                        'student_id' => $this->student->id,
                        'status' => AttendanceStatus::Present->value,
                        'notes' => 'Active in class',
                    ],
                ],
            ])
            ->assertRedirect(route('subject-attendance.create', ['schedule' => $this->schedule->id, 'date' => $date]));

        $this->assertDatabaseHas('subject_attendances', [
            'schedule_id' => $this->schedule->id,
            'student_id' => $this->student->id,
            'status' => AttendanceStatus::Present->value,
        ]);

        // Re-submitting for the same schedule + date updates instead of duplicating
        $this->actingAs($this->teacher)
            ->post(route('subject-attendance.store', $this->schedule), [
                'date' => $date,
                'attendances' => [
                    [
                        'student_id' => $this->student->id,
                        'status' => AttendanceStatus::Late->value,
                        'notes' => 'Arrived 10 min late',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1, SubjectAttendance::count());
        $this->assertSame(AttendanceStatus::Late, SubjectAttendance::first()->status);

        // Student sees per-subject breakdown & record
        $this->actingAs($this->student)
            ->get(route('student.subject-attendance.index'))
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('100%')
            ->assertSee('Arrived 10 min late');
    }

    public function test_learning_materials_upload_classroom_visibility_and_deletion(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('algebra-notes.pdf', 120, 'application/pdf');

        $this->actingAs($this->teacher)
            ->post(route('materials.store'), [
                'classroom_id' => $this->classroomA->id,
                'subject_id' => $this->math->id,
                'title' => 'Quadratic Equations PDF',
                'description' => 'Read before Monday lecture.',
                'file' => $file,
                'external_url' => 'https://example.org/algebra',
            ])
            ->assertRedirect(route('materials.index'));

        $material = Material::firstOrFail();
        $this->assertNotNull($material->file_path);
        Storage::disk('public')->assertExists($material->file_path);

        // Classroom A student sees it
        $this->actingAs($this->student)
            ->get(route('materials.index'))
            ->assertOk()
            ->assertSee('Quadratic Equations PDF');

        // Classroom B student does NOT see Classroom A material
        $this->actingAs($this->otherClassStudent)
            ->get(route('materials.index'))
            ->assertOk()
            ->assertDontSee('Quadratic Equations PDF');

        // Other teacher cannot delete it
        $this->actingAs($this->otherTeacher)
            ->delete(route('materials.destroy', $material))
            ->assertForbidden();

        // Owner teacher can delete it and file is removed
        $filePath = $material->file_path;
        $this->actingAs($this->teacher)
            ->delete(route('materials.destroy', $material))
            ->assertRedirect(route('materials.index'));

        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
        Storage::disk('public')->assertMissing($filePath);
    }

    public function test_digital_assignments_end_to_end_notification_submission_late_detection_and_grading(): void
    {
        Notification::fake();
        Storage::fake('public');

        // 1. Teacher creates assignment -> notifies Classroom A student only
        $this->actingAs($this->teacher)
            ->post(route('assignments.store'), [
                'classroom_id' => $this->classroomA->id,
                'subject_id' => $this->math->id,
                'title' => 'Algebra Homework 1',
                'instructions' => 'Solve questions 1 to 10.',
                'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'max_score' => 50,
            ])
            ->assertRedirect(route('assignments.index'));

        $assignment = Assignment::firstOrFail();
        Notification::assertSentTo($this->student, AssignmentActivityNotification::class);
        Notification::assertNotSentTo($this->otherClassStudent, AssignmentActivityNotification::class);
        $this->assertDatabaseHas('activity_logs', ['action' => 'assignment.created']);

        // 2. Other classroom student cannot access the assignment
        $this->actingAs($this->otherClassStudent)
            ->get(route('student.assignments.show', $assignment))
            ->assertForbidden();

        // 3. Classroom A student submits answer + attachment on time
        $submissionFile = UploadedFile::fake()->create('answers.pdf', 80, 'application/pdf');
        $this->actingAs($this->student)
            ->post(route('student.assignments.submit', $assignment), [
                'answer_text' => 'My complete solutions are attached.',
                'file' => $submissionFile,
            ])
            ->assertRedirect(route('student.assignments.show', $assignment));

        $submission = AssignmentSubmission::firstOrFail();
        $this->assertFalse($submission->is_late);
        Storage::disk('public')->assertExists($submission->file_path);

        // 4. Past-due assignment marks submission as Late
        $overdueAssignment = Assignment::create([
            'classroom_id' => $this->classroomA->id,
            'subject_id' => $this->math->id,
            'teacher_id' => $this->teacher->id,
            'title' => 'Overdue Quiz',
            'instructions' => 'Submit immediately.',
            'due_at' => now()->subHours(3),
            'max_score' => 100,
        ]);

        $this->actingAs($this->student)
            ->post(route('student.assignments.submit', $overdueAssignment), [
                'answer_text' => 'Late submission answer',
            ])
            ->assertRedirect(route('student.assignments.show', $overdueAssignment));

        $lateSubmission = AssignmentSubmission::where('assignment_id', $overdueAssignment->id)->firstOrFail();
        $this->assertTrue($lateSubmission->is_late);

        // 5. Teacher grades both submissions (40/50 = 80%, 90/100 = 90% => avg 85.0%)
        $this->actingAs($this->teacher)
            ->patch(route('assignments.submissions.grade', $submission), [
                'score' => 40,
                'feedback' => 'Well structured steps.',
            ])
            ->assertRedirect();

        $this->actingAs($this->teacher)
            ->patch(route('assignments.submissions.grade', $lateSubmission), [
                'score' => 90,
                'feedback' => 'Strong answer despite being late.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', ['action' => 'assignment.graded']);
        $this->assertEquals(40.0, (float) $submission->fresh()->score);

        // 6. AssignmentService computes normalized average accurately & Gradebook renders LMS sync UI
        $averages = app(AssignmentService::class)->getStudentAssignmentAverages($this->classroomA->id, $this->math->id);
        $this->assertArrayHasKey($this->student->id, $averages);
        $this->assertSame(85.0, $averages[$this->student->id]);

        $this->actingAs($this->teacher)
            ->get(route('grades.index', [
                'classroom_id' => $this->classroomA->id,
                'subject_id' => $this->math->id,
                'semester' => 1,
            ]))
            ->assertOk()
            ->assertSee('Auto-Fill Assignment Scores from LMS')
            ->assertSee('85.0');
    }
}
