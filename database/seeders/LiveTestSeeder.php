<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LiveTestSeeder extends Seeder
{
    /**
     * Seed dedicated fresh dummy data specifically for live browser E2E testing.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $password = Hash::make('password');

        $adminRoleId = Role::where('slug', Role::HEAD_ADMIN)->value('id');
        $teacherRoleId = Role::where('slug', Role::TEACHER)->value('id');
        $studentRoleId = Role::where('slug', Role::STUDENT)->value('id');

        $activeYear = AcademicYear::updateOrCreate(
            ['name' => '2026/2027'],
            [
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'is_active' => true,
            ]
        );

        // Dedicated QA accounts
        $qaAdmin = User::updateOrCreate(
            ['email' => 'qa.admin@siakad.test'],
            [
                'role_id' => $adminRoleId,
                'name' => 'QA Head Admin',
                'username' => 'qa_admin',
                'phone' => '0899-0001-0001',
                'address' => 'QA Testing Office',
                'password' => $password,
            ]
        );

        $qaTeacher = User::updateOrCreate(
            ['email' => 'qa.teacher@siakad.test'],
            [
                'role_id' => $teacherRoleId,
                'name' => 'QA Homeroom Teacher',
                'username' => 'qa_teacher',
                'phone' => '0899-0002-0001',
                'address' => 'QA Faculty Room',
                'password' => $password,
            ]
        );

        $qaClassroom = Classroom::updateOrCreate(
            [
                'academic_year_id' => $activeYear->id,
                'name' => 'XII QA Test',
            ],
            [
                'homeroom_teacher_id' => $qaTeacher->id,
                'grade_level' => '12',
                'description' => 'Dedicated classroom for live browser E2E testing',
            ]
        );

        $qaStudent1 = User::updateOrCreate(
            ['email' => 'qa.student1@siakad.test'],
            [
                'role_id' => $studentRoleId,
                'classroom_id' => $qaClassroom->id,
                'name' => 'QA Student Satu',
                'username' => 'qa_student1',
                'phone' => '0899-0003-0001',
                'address' => 'Jl. Testing No. 1',
                'password' => $password,
            ]
        );

        $qaStudent2 = User::updateOrCreate(
            ['email' => 'qa.student2@siakad.test'],
            [
                'role_id' => $studentRoleId,
                'classroom_id' => $qaClassroom->id,
                'name' => 'QA Student Dua',
                'username' => 'qa_student2',
                'phone' => '0899-0003-0002',
                'address' => 'Jl. Testing No. 2',
                'password' => $password,
            ]
        );

        // Seed 3 past days of attendance for QA Student Dua with 2 Absents so EWS triggers clearly
        $pastDates = [
            [today()->subDays(4)->toDateString(), AttendanceStatus::Present->value, 'On time'],
            [today()->subDays(3)->toDateString(), AttendanceStatus::Absent->value, 'Unexcused absence (QA)'],
            [today()->subDays(2)->toDateString(), AttendanceStatus::Absent->value, 'Unexcused absence (QA)'],
        ];

        foreach ($pastDates as [$date, $status, $notes]) {
            Attendance::updateOrCreate(
                ['student_id' => $qaStudent2->id, 'date' => $date],
                [
                    'teacher_id' => $qaTeacher->id,
                    'time' => '07:30:00',
                    'status' => $status,
                    'notes' => $notes,
                ]
            );
        }

        // Seed 1 overdue bill for QA Student Satu so EWS overdue billing also displays QA data
        Bill::updateOrCreate(
            [
                'student_id' => $qaStudent1->id,
                'title' => 'QA Overdue Tuition Test',
            ],
            [
                'description' => 'Dedicated overdue bill for QA live browser testing.',
                'amount' => 600000,
                'due_date' => today()->subDays(12)->toDateString(),
                'status' => BillStatus::Unpaid->value,
            ]
        );

        // Clear any leftover today's leave requests / notifications for clean live QA runs
        $qaStudent1->leaveRequests()->whereDate('date', today()->addDays(3)->toDateString())->delete();
        $qaStudent1->notifications()->delete();
        $qaTeacher->notifications()->delete();

        $this->command->info('Seeded dedicated LiveTestSeeder QA data successfully.');
    }
}
