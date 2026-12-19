<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearAndClassroomTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->admin = User::create([
            'role_id' => Role::where('slug', Role::HEAD_ADMIN)->first()->id,
            'name' => 'Admin User',
            'username' => 'admin_test',
            'email' => 'admin@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacher = User::create([
            'role_id' => Role::where('slug', Role::TEACHER)->first()->id,
            'name' => 'Teacher User',
            'username' => 'teacher_test',
            'email' => 'teacher@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->student = User::create([
            'role_id' => Role::where('slug', Role::STUDENT)->first()->id,
            'name' => 'Student User',
            'username' => 'student_test',
            'email' => 'student@test.local',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_non_admins_cannot_access_academic_years_or_classrooms(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('admin.academic-years.index'))
            ->assertForbidden();

        $this->actingAs($this->student)
            ->get(route('admin.classrooms.index'))
            ->assertForbidden();
    }

    public function test_admin_can_create_and_activate_single_academic_year(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.academic-years.store'), [
                'name' => '2025/2026',
                'start_date' => '2025-07-01',
                'end_date' => '2026-06-30',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.academic-years.index'));

        $firstYear = AcademicYear::where('name', '2025/2026')->firstOrFail();
        $this->assertTrue($firstYear->is_active);

        // Creating another active academic year deactivates the first one
        $this->actingAs($this->admin)
            ->post(route('admin.academic-years.store'), [
                'name' => '2026/2027',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.academic-years.index'));

        $secondYear = AcademicYear::where('name', '2026/2027')->firstOrFail();
        $this->assertFalse($firstYear->fresh()->is_active);
        $this->assertTrue($secondYear->is_active);

        // Activating the first year switches active status back
        $this->actingAs($this->admin)
            ->patch(route('admin.academic-years.activate', $firstYear))
            ->assertRedirect();

        $this->assertTrue($firstYear->fresh()->is_active);
        $this->assertFalse($secondYear->fresh()->is_active);
    }

    public function test_academic_year_with_classrooms_cannot_be_deleted(): void
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.academic-years.destroy', $year))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('academic_years', ['id' => $year->id]);
    }

    public function test_admin_can_crud_classroom_and_validate_homeroom_teacher_role(): void
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        // Assigning a student as homeroom teacher must fail validation
        $this->actingAs($this->admin)
            ->post(route('admin.classrooms.store'), [
                'academic_year_id' => $year->id,
                'homeroom_teacher_id' => $this->student->id,
                'name' => 'X IPA 1',
                'grade_level' => '10',
            ])
            ->assertSessionHasErrors('homeroom_teacher_id');

        // Valid creation with a teacher
        $this->actingAs($this->admin)
            ->post(route('admin.classrooms.store'), [
                'academic_year_id' => $year->id,
                'homeroom_teacher_id' => $this->teacher->id,
                'name' => 'X IPA 1',
                'grade_level' => '10',
                'description' => 'Science Class',
            ])
            ->assertRedirect(route('admin.classrooms.index'));

        $classroom = Classroom::where('name', 'X IPA 1')->firstOrFail();
        $this->assertSame($this->teacher->id, $classroom->homeroom_teacher_id);

        // Duplicate name in same academic year fails
        $this->actingAs($this->admin)
            ->post(route('admin.classrooms.store'), [
                'academic_year_id' => $year->id,
                'name' => 'X IPA 1',
                'grade_level' => '10',
            ])
            ->assertSessionHasErrors('name');

        // Teacher assigned as homeroom teacher cannot be deleted
        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->teacher))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('users', ['id' => $this->teacher->id]);
    }

    public function test_admin_can_sync_students_to_classroom_and_prevent_deleting_populated_classroom(): void
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        // Syncing a non-student fails
        $this->actingAs($this->admin)
            ->put(route('admin.classrooms.students.sync', $classroom), [
                'student_ids' => [$this->teacher->id],
            ])
            ->assertSessionHasErrors('student_ids');

        // Syncing a valid student succeeds
        $this->actingAs($this->admin)
            ->put(route('admin.classrooms.students.sync', $classroom), [
                'student_ids' => [$this->student->id],
            ])
            ->assertRedirect(route('admin.classrooms.show', $classroom));

        $this->assertSame($classroom->id, $this->student->fresh()->classroom_id);

        // Deleting a classroom with enrolled students is blocked
        $this->actingAs($this->admin)
            ->delete(route('admin.classrooms.destroy', $classroom))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('classrooms', ['id' => $classroom->id]);

        // Unassigning all students allows deletion
        $this->actingAs($this->admin)
            ->put(route('admin.classrooms.students.sync', $classroom), [
                'student_ids' => [],
            ])
            ->assertRedirect(route('admin.classrooms.show', $classroom));

        $this->assertNull($this->student->fresh()->classroom_id);

        $this->actingAs($this->admin)
            ->delete(route('admin.classrooms.destroy', $classroom))
            ->assertRedirect(route('admin.classrooms.index'));

        $this->assertSoftDeleted('classrooms', ['id' => $classroom->id]);
    }

    public function test_teacher_can_filter_students_by_classroom_when_recording_attendance(): void
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $classA = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $classB = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X IPA 2',
            'grade_level' => '10',
        ]);

        $studentB = User::create([
            'role_id' => Role::where('slug', Role::STUDENT)->first()->id,
            'classroom_id' => $classB->id,
            'name' => 'Second Student',
            'username' => 'student_b',
            'email' => 'student_b@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->student->update(['classroom_id' => $classA->id]);

        $this->actingAs($this->teacher)
            ->get(route('attendance.create', ['classroom_id' => $classA->id]))
            ->assertOk()
            ->assertSee($this->student->name)
            ->assertDontSee($studentB->name);
    }

    public function test_student_profile_and_admin_dashboard_render_classroom_data(): void
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'homeroom_teacher_id' => $this->teacher->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->student->update(['classroom_id' => $classroom->id]);

        $this->actingAs($this->student)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('X IPA 1')
            ->assertSee('2026/2027');

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('AY 2026/2027');
    }

    public function test_non_student_users_never_persist_classroom_id_and_filters_work(): void
    {
        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'XI IPA 1',
            'grade_level' => '11',
        ]);

        // Creating a teacher with classroom_id should store classroom_id as null
        $teacherRoleId = Role::where('slug', Role::TEACHER)->first()->id;

        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'role_id' => $teacherRoleId,
                'classroom_id' => $classroom->id,
                'name' => 'Another Teacher',
                'username' => 'teacher_two',
                'email' => 'teacher2@test.local',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $newTeacher = User::where('email', 'teacher2@test.local')->firstOrFail();
        $this->assertNull($newTeacher->classroom_id);

        // Assign student to classroom and verify classroom filters across admin pages
        $this->student->update(['classroom_id' => $classroom->id]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index', ['classroom_id' => $classroom->id]))
            ->assertOk()
            ->assertSee($this->student->name)
            ->assertDontSee($newTeacher->name);

        $this->actingAs($this->admin)
            ->get(route('admin.attendance.index', ['classroom_id' => $classroom->id]))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('admin.bills.index', ['classroom_id' => $classroom->id]))
            ->assertOk();
    }

    public function test_academic_year_requires_end_date_after_start_date(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.academic-years.store'), [
                'name' => '2027/2028',
                'start_date' => '2027-07-01',
                'end_date' => '2027-06-30',
            ])
            ->assertSessionHasErrors('end_date');
    }
}
