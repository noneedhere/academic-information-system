<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportAndExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacherA;

    private User $teacherB;

    private User $studentA;

    private User $studentB;

    private Classroom $classX1;

    private Classroom $classX2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $adminRoleId = Role::where('slug', Role::HEAD_ADMIN)->value('id');
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');
        $studentRoleId = Role::where('slug', Role::STUDENT)->value('id');

        $this->admin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Admin Export',
            'username' => 'admin_exp',
            'email' => 'admin.exp@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacherA = User::create([
            'role_id' => $teacherRoleId,
            'name' => 'Teacher A',
            'username' => 'teacher_a',
            'email' => 'teachera@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->teacherB = User::create([
            'role_id' => $teacherRoleId,
            'name' => 'Teacher B',
            'username' => 'teacher_b',
            'email' => 'teacherb@test.local',
            'password' => bcrypt('password'),
        ]);

        $year = AcademicYear::create([
            'name' => '2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);

        $this->classX1 = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X IPA 1',
            'grade_level' => '10',
        ]);

        $this->classX2 = Classroom::create([
            'academic_year_id' => $year->id,
            'name' => 'X IPA 2',
            'grade_level' => '10',
        ]);

        $this->studentA = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classX1->id,
            'name' => 'Student Alpha',
            'username' => 'student_alpha',
            'email' => 'alpha@test.local',
            'password' => bcrypt('password'),
        ]);

        $this->studentB = User::create([
            'role_id' => $studentRoleId,
            'classroom_id' => $this->classX2->id,
            'name' => 'Student Beta',
            'username' => 'student_beta',
            'email' => 'beta@test.local',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_authorization_blocks_unauthorized_roles_from_import_and_exports(): void
    {
        $this->actingAs($this->teacherA)
            ->get(route('admin.users.import'))
            ->assertForbidden();

        $this->actingAs($this->teacherA)
            ->get(route('admin.bills.export', ['format' => 'csv']))
            ->assertForbidden();

        $this->actingAs($this->studentA)
            ->get(route('attendance.export', ['format' => 'pdf']))
            ->assertForbidden();

        $this->actingAs($this->studentA)
            ->get(route('admin.attendance.export', ['format' => 'csv']))
            ->assertForbidden();
    }

    public function test_admin_can_download_user_import_csv_template(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.users.import.template'));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('name,username,email,role,classroom,phone,address,password', $content);
    }

    public function test_admin_can_bulk_import_users_from_csv_with_semicolon_delimiter_and_duplicate_skipping(): void
    {
        $csv = "\xEF\xBB\xBFname;username;email;role;classroom;phone;address;password\n"
            ."Nadia Putri;nadia_putri;nadia@test.local;student;X IPA 1;08130001;Jakarta;\n"
            ."Pak Agus;pak_agus;agus@test.local;teacher;X IPA 1;08120002;Bandung;secret999\n"
            ."Duplicate User;student_alpha;alpha@test.local;student;X IPA 1;;;\n";

        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('admin.users.import.store'), [
                'file' => $file,
                'default_password' => 'defaultpass123',
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success', 'Imported 2 users successfully. (1 duplicate skipped.)');

        $nadia = User::where('email', 'nadia@test.local')->firstOrFail();
        $this->assertSame($this->classX1->id, $nadia->classroom_id);
        $this->assertTrue(Hash::check('defaultpass123', $nadia->password));

        // Teacher ignores classroom column and uses custom password
        $agus = User::where('email', 'agus@test.local')->firstOrFail();
        $this->assertNull($agus->classroom_id);
        $this->assertTrue($agus->isTeacher());
        $this->assertTrue(Hash::check('secret999', $agus->password));
    }

    public function test_user_import_reports_row_validation_errors_while_importing_valid_rows(): void
    {
        $csv = "name,username,email,role,classroom,phone,address,password\n"
            ."Valid Student,valid_student,valid@test.local,student,X IPA 2,,,\n"
            ."Bad Row,bad_user,not-an-email,student,NonExistentClass,,,\n";

        $file = UploadedFile::fake()->createWithContent('mixed.csv', $csv);

        $this->actingAs($this->admin)
            ->post(route('admin.users.import.store'), [
                'file' => $file,
                'default_password' => 'defaultpass123',
                'skip_duplicates' => '1',
            ])
            ->assertRedirect(route('admin.users.import'))
            ->assertSessionHas('warning')
            ->assertSessionHas('import_summary', fn (array $summary) => $summary['imported'] === 1 && $summary['failed'] === 1);

        $this->assertDatabaseHas('users', ['email' => 'valid@test.local', 'classroom_id' => $this->classX2->id]);
        $this->assertDatabaseMissing('users', ['username' => 'bad_user']);
    }

    public function test_admin_and_teacher_can_export_filtered_attendance_as_csv_and_pdf(): void
    {
        Attendance::create([
            'student_id' => $this->studentA->id,
            'teacher_id' => $this->teacherA->id,
            'date' => '2026-12-20',
            'time' => '07:30:00',
            'status' => AttendanceStatus::Present->value,
            'notes' => '=HYPERLINK("evil")',
        ]);

        Attendance::create([
            'student_id' => $this->studentB->id,
            'teacher_id' => $this->teacherB->id,
            'date' => '2026-12-20',
            'time' => '07:45:00',
            'status' => AttendanceStatus::Absent->value,
            'notes' => 'Unexcused',
        ]);

        // Admin CSV filtered by classroom X IPA 1
        $csvResponse = $this->actingAs($this->admin)
            ->get(route('admin.attendance.export', [
                'format' => 'csv',
                'classroom_id' => $this->classX1->id,
            ]));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Student Alpha', $csvContent);
        $this->assertStringNotContainsString('Student Beta', $csvContent);
        // Formula injection neutralized with leading apostrophe
        $this->assertStringContainsString("'=HYPERLINK", $csvContent);

        // Admin PDF export returns valid PDF binary
        $pdfResponse = $this->actingAs($this->admin)
            ->get(route('admin.attendance.export', ['format' => 'pdf']));

        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Teacher CSV only exports Teacher A's own records
        $teacherCsvResponse = $this->actingAs($this->teacherA)
            ->get(route('attendance.export', ['format' => 'csv']));

        $teacherCsvResponse->assertOk();
        $teacherCsv = $teacherCsvResponse->streamedContent();
        $this->assertStringContainsString('Student Alpha', $teacherCsv);
        $this->assertStringNotContainsString('Student Beta', $teacherCsv);

        // Teacher PDF export works
        $teacherPdfResponse = $this->actingAs($this->teacherA)
            ->get(route('attendance.export', ['format' => 'pdf']));

        $teacherPdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $teacherPdfResponse->getContent());
    }

    public function test_admin_can_export_filtered_bills_as_csv_and_pdf(): void
    {
        Bill::create([
            'student_id' => $this->studentA->id,
            'title' => 'SPP Desember 2026',
            'amount' => 750000,
            'due_date' => '2026-12-10',
            'status' => BillStatus::Paid->value,
        ]);

        Bill::create([
            'student_id' => $this->studentB->id,
            'title' => 'SPP Januari 2027',
            'amount' => 750000,
            'due_date' => '2027-01-10',
            'status' => BillStatus::Unpaid->value,
        ]);

        // Filtered CSV by status = unpaid
        $csvResponse = $this->actingAs($this->admin)
            ->get(route('admin.bills.export', [
                'format' => 'csv',
                'status' => BillStatus::Unpaid->value,
            ]));

        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('SPP Januari 2027', $csvContent);
        $this->assertStringNotContainsString('SPP Desember 2026', $csvContent);

        // PDF financial report
        $pdfResponse = $this->actingAs($this->admin)
            ->get(route('admin.bills.export', ['format' => 'pdf']));

        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }
}
