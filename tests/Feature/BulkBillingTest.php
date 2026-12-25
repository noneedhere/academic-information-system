<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Models\AcademicYear;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkBillingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private AcademicYear $year2026;

    private AcademicYear $year2025;

    private Classroom $classX1;

    private Classroom $classX2;

    private Classroom $classXI1;

    private Classroom $emptyClass;

    private Classroom $archivedClass;

    private User $studentX1A;

    private User $studentX1B;

    private User $studentX2A;

    private User $studentXI1A;

    private User $unassignedStudent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $adminRoleId = Role::where('slug', Role::HEAD_ADMIN)->value('id');
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');
        $studentRoleId = Role::where('slug', Role::STUDENT)->value('id');

        $this->admin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Admin Bulk',
            'username' => 'admin_bulk',
            'email' => 'admin.bulk@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacher = User::create([
            'role_id' => $teacherRoleId,
            'name' => 'Teacher Bulk',
            'username' => 'teacher_bulk',
            'email' => 'teacher.bulk@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->year2025 = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-07-01',
            'end_date' => '2026-06-30',
            'is_active' => false,
        ]);

        $this->year2026 = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->classX1 = Classroom::create([
            'academic_year_id' => $this->year2026->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->classX2 = Classroom::create([
            'academic_year_id' => $this->year2026->id,
            'name' => 'X IPA 2',
            'grade_level' => '10',
        ]);

        $this->classXI1 = Classroom::create([
            'academic_year_id' => $this->year2026->id,
            'name' => 'XI IPA 1',
            'grade_level' => '11',
        ]);

        $this->emptyClass = Classroom::create([
            'academic_year_id' => $this->year2026->id,
            'name' => 'XII IPS 1',
            'grade_level' => '12',
        ]);

        $this->archivedClass = Classroom::create([
            'academic_year_id' => $this->year2025->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->studentX1A = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classX1->id,
            'name' => 'Student X1 A',
            'username' => 'student_x1a',
            'email' => 'x1a@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->studentX1B = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classX1->id,
            'name' => 'Student X1 B',
            'username' => 'student_x1b',
            'email' => 'x1b@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->studentX2A = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classX2->id,
            'name' => 'Student X2 A',
            'username' => 'student_x2a',
            'email' => 'x2a@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->studentXI1A = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classXI1->id,
            'name' => 'Student XI1 A',
            'username' => 'student_xi1a',
            'email' => 'xi1a@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->unassignedStudent = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => null,
            'name' => 'Unassigned Student',
            'username' => 'student_unassigned',
            'email' => 'unassigned@test.local',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_non_admins_cannot_access_bulk_billing(): void
    {
        $this->actingAs($this->teacher)
            ->get(route('admin.bills.bulk.create'))
            ->assertForbidden();

        $this->actingAs($this->studentX1A)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'all_students',
                'title' => 'Unauthorized Bill',
                'amount' => 100000,
                'due_date' => '2027-02-10',
            ])
            ->assertForbidden();
    }

    public function test_admin_can_view_bulk_billing_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.bills.bulk.create'))
            ->assertOk()
            ->assertSee('Bulk Generate Bills')
            ->assertSee('X IPA 1')
            ->assertSee('2026/2027');
    }

    public function test_admin_can_generate_bulk_bills_for_specific_classroom(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'classroom',
                'classroom_id' => $this->classX1->id,
                'title' => 'SPP Februari 2027',
                'description' => 'Monthly tuition',
                'amount' => 750000,
                'due_date' => '2027-02-10',
                'status' => BillStatus::Unpaid->value,
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.bills.index'))
            ->assertSessionHas('success', 'Generated 2 bills successfully.');

        $this->assertSame(2, Bill::where('title', 'SPP Februari 2027')->count());
        $this->assertDatabaseHas('bills', ['student_id' => $this->studentX1A->id, 'title' => 'SPP Februari 2027']);
        $this->assertDatabaseHas('bills', ['student_id' => $this->studentX1B->id, 'title' => 'SPP Februari 2027']);
        $this->assertDatabaseMissing('bills', ['student_id' => $this->studentX2A->id, 'title' => 'SPP Februari 2027']);
    }

    public function test_admin_can_generate_bulk_bills_by_grade_level_and_skip_duplicates(): void
    {
        // Pre-create bill for one student in Grade 10
        Bill::create([
            'student_id' => $this->studentX1A->id,
            'title' => 'Uang Praktikum 2027',
            'amount' => 300000,
            'due_date' => '2027-03-01',
            'status' => BillStatus::Unpaid->value,
        ]);

        // Generate for all Grade 10 in AY 2026/2027 (3 students total: 2 in X1, 1 in X2)
        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'grade_level',
                'grade_level' => '10',
                'academic_year_id' => $this->year2026->id,
                'title' => 'Uang Praktikum 2027',
                'amount' => 300000,
                'due_date' => '2027-03-01',
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.bills.index'))
            ->assertSessionHas('success', 'Generated 2 bills successfully. (1 duplicate skipped.)');

        $this->assertSame(3, Bill::where('title', 'Uang Praktikum 2027')->count());
        $this->assertDatabaseMissing('bills', ['student_id' => $this->studentXI1A->id, 'title' => 'Uang Praktikum 2027']);

        // Running again skips all 3 and flashes info message
        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'grade_level',
                'grade_level' => '10',
                'academic_year_id' => $this->year2026->id,
                'title' => 'Uang Praktikum 2027',
                'amount' => 300000,
                'due_date' => '2027-03-01',
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.bills.index'))
            ->assertSessionHas('info');

        $this->assertSame(3, Bill::where('title', 'Uang Praktikum 2027')->count());
    }

    public function test_admin_can_generate_bulk_bills_by_academic_year_and_all_students(): void
    {
        // Academic year 2026/2027 targets the 4 enrolled students (excludes unassignedStudent)
        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'academic_year',
                'academic_year_id' => $this->year2026->id,
                'title' => 'Kegiatan OSIS 2027',
                'amount' => 150000,
                'due_date' => '2027-04-01',
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.bills.index'))
            ->assertSessionHas('success', 'Generated 4 bills successfully.');

        $this->assertDatabaseMissing('bills', [
            'student_id' => $this->unassignedStudent->id,
            'title' => 'Kegiatan OSIS 2027',
        ]);

        // All students targets all 5 students (only 1 new bill created because 4 are skipped)
        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'all_students',
                'title' => 'Kegiatan OSIS 2027',
                'amount' => 150000,
                'due_date' => '2027-04-01',
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.bills.index'))
            ->assertSessionHas('success', 'Generated 1 bill successfully. (4 duplicates skipped.)');

        $this->assertSame(5, Bill::where('title', 'Kegiatan OSIS 2027')->count());
    }

    public function test_bulk_billing_returns_validation_error_when_no_students_match(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'classroom',
                'classroom_id' => $this->emptyClass->id,
                'title' => 'Empty Class Bill',
                'amount' => 250000,
                'due_date' => '2027-05-01',
                'skip_duplicates' => '1',
            ])
            ->assertSessionHasErrors('target_type');

        $this->assertSame(0, Bill::where('title', 'Empty Class Bill')->count());
    }

    public function test_bulk_billing_can_allow_duplicates_when_checkbox_unchecked(): void
    {
        Bill::create([
            'student_id' => $this->studentX1A->id,
            'title' => 'Remedial Fee',
            'amount' => 50000,
            'due_date' => '2027-05-15',
            'status' => BillStatus::Unpaid->value,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.bills.bulk.store'), [
                'target_type' => 'classroom',
                'classroom_id' => $this->classX1->id,
                'title' => 'Remedial Fee',
                'amount' => 50000,
                'due_date' => '2027-05-15',
            ])
            ->assertRedirect(route('admin.bills.index'))
            ->assertSessionHas('success', 'Generated 2 bills successfully.');

        $this->assertSame(3, Bill::where('title', 'Remedial Fee')->count());
    }
}
