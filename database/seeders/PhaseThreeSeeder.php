<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\RecurringBillTemplate;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PhaseThreeSeeder extends Seeder
{
    /**
     * Seed Phase 3 demo data: Parent account, Subjects, Schedules, and sample Grades.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $parentRoleId = Role::where('slug', Role::PARENT)->value('id');
        $demoStudent = User::where('email', 'student@siakad.test')->first();
        $secondStudent = User::where('email', 'ahmad.fauzan@siakad.test')->first();
        $demoTeacher = User::where('email', 'teacher@siakad.test')->first();
        $budiTeacher = User::where('email', 'budi.santoso@siakad.test')->first();

        // 1. Demo Parent account linked to demo students
        if ($parentRoleId) {
            $parent = User::updateOrCreate(
                ['email' => 'parent@siakad.test'],
                [
                    'role_id' => $parentRoleId,
                    'name' => 'Demo Parent',
                    'username' => 'parent',
                    'phone' => '0815-5000-0001',
                    'address' => 'Jl. Melati No. 10, Jakarta Timur',
                    'password' => Hash::make('password'),
                ]
            );

            $childIds = array_filter([$demoStudent?->id, $secondStudent?->id]);
            if (! empty($childIds)) {
                $parent->children()->syncWithoutDetaching($childIds);
            }
        }

        // 2. Core Subjects
        $subjectsData = [
            ['code' => 'MAT-10', 'name' => 'Mathematics', 'description' => 'Algebra, Calculus, and Geometry'],
            ['code' => 'FIS-10', 'name' => 'Physics', 'description' => 'Mechanics, Optics, and Electricity'],
            ['code' => 'BIO-10', 'name' => 'Biology', 'description' => 'Cell Biology, Genetics, and Ecology'],
            ['code' => 'ENG-10', 'name' => 'English Language', 'description' => 'Reading, Writing, and Academic Communication'],
            ['code' => 'INF-10', 'name' => 'Informatics', 'description' => 'Algorithms, Programming, and Data Literacy'],
        ];

        $subjects = [];
        foreach ($subjectsData as $item) {
            $subjects[$item['code']] = Subject::updateOrCreate(
                ['code' => $item['code']],
                $item
            );
        }

        // 3. Weekly Schedules for X IPA 1 & X IPA 2
        $activeYear = AcademicYear::current();
        $classX1 = $activeYear
            ? Classroom::where('academic_year_id', $activeYear->id)->where('name', 'X IPA 1')->first()
            : null;
        $classX2 = $activeYear
            ? Classroom::where('academic_year_id', $activeYear->id)->where('name', 'X IPA 2')->first()
            : null;

        if ($classX1 && $demoTeacher) {
            $slots = [
                [1, '07:30:00', '09:00:00', 'MAT-10', $demoTeacher->id, 'R-101'],
                [1, '09:15:00', '10:45:00', 'FIS-10', $budiTeacher?->id ?? $demoTeacher->id, 'Lab Fisika'],
                [2, '07:30:00', '09:00:00', 'BIO-10', $demoTeacher->id, 'Lab Biologi'],
                [3, '08:00:00', '09:30:00', 'ENG-10', $budiTeacher?->id ?? $demoTeacher->id, 'R-101'],
                [4, '07:30:00', '09:00:00', 'INF-10', $demoTeacher->id, 'Lab Komputer'],
            ];

            foreach ($slots as [$day, $start, $end, $code, $teacherId, $room]) {
                Schedule::updateOrCreate(
                    [
                        'classroom_id' => $classX1->id,
                        'day_of_week' => $day,
                        'start_time' => $start,
                    ],
                    [
                        'subject_id' => $subjects[$code]->id,
                        'teacher_id' => $teacherId,
                        'end_time' => $end,
                        'room' => $room,
                    ]
                );
            }
        }

        if ($classX2 && ($budiTeacher || $demoTeacher)) {
            Schedule::updateOrCreate(
                [
                    'classroom_id' => $classX2->id,
                    'day_of_week' => 1,
                    'start_time' => '09:15:00',
                ],
                [
                    'subject_id' => $subjects['MAT-10']->id,
                    'teacher_id' => $budiTeacher?->id ?? $demoTeacher->id,
                    'end_time' => '10:45:00',
                    'room' => 'R-102',
                ]
            );
        }

        // 4. Sample Semester 1 Grades for X IPA 1 students
        if ($classX1 && $activeYear && $demoTeacher) {
            $students = User::where('classroom_id', $classX1->id)->get();
            foreach ($students as $studentIndex => $student) {
                foreach (array_values($subjects) as $subjIndex => $subject) {
                    $assignment = min(98, 78 + (($studentIndex * 3 + $subjIndex * 4) % 18));
                    $midterm = min(96, 75 + (($studentIndex * 5 + $subjIndex * 3) % 20));
                    $final = min(99, 80 + (($studentIndex * 2 + $subjIndex * 5) % 17));
                    $finalGrade = Grade::computeFinalGrade($assignment, $midterm, $final);

                    Grade::updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'subject_id' => $subject->id,
                            'academic_year_id' => $activeYear->id,
                            'semester' => 1,
                        ],
                        [
                            'classroom_id' => $classX1->id,
                            'teacher_id' => $demoTeacher->id,
                            'assignment_score' => $assignment,
                            'midterm_score' => $midterm,
                            'final_score' => $final,
                            'final_grade' => $finalGrade,
                            'letter_grade' => Grade::computeLetterGrade($finalGrade),
                            'notes' => $finalGrade >= 85 ? 'Excellent progress' : 'Good consistent effort',
                        ]
                    );
                }
            }
        }

        // 5. Sample Announcements & Academic Calendar Events
        $admin = User::where('email', 'admin@siakad.test')->first();
        if ($admin) {
            $announcements = [
                [
                    'title' => 'Semester 1 Final Exam Schedule (UAS)',
                    'content' => 'Final examinations for Academic Year 2026/2027 Semester 1 will begin next month. Please ensure all tuition bills and attendance records are up to date.',
                    'target_role' => 'all',
                    'classroom_id' => null,
                    'is_pinned' => true,
                    'event_date' => today()->addDays(14)->toDateString(),
                ],
                [
                    'title' => 'Parent-Teacher Report Card Conference',
                    'content' => 'Parents and guardians are invited to review Semester 1 E-Report Cards and discuss student academic progress with homeroom teachers.',
                    'target_role' => 'parent',
                    'classroom_id' => null,
                    'is_pinned' => false,
                    'event_date' => today()->addDays(25)->toDateString(),
                ],
            ];

            if ($classX1) {
                $announcements[] = [
                    'title' => 'X IPA 1 Physics Lab Safety Briefing',
                    'content' => 'All X IPA 1 students must bring lab coats for Monday Physics laboratory practice.',
                    'target_role' => 'student',
                    'classroom_id' => $classX1->id,
                    'is_pinned' => false,
                    'event_date' => today()->addDays(4)->toDateString(),
                ];
            }

            foreach ($announcements as $item) {
                Announcement::updateOrCreate(
                    ['title' => $item['title']],
                    array_merge($item, [
                        'author_id' => $admin->id,
                        'published_at' => now(),
                    ])
                );
            }
        }

        // 6. Sample Recurring Monthly SPP Template (paused by default until admin activates)
        if ($activeYear) {
            RecurringBillTemplate::updateOrCreate(
                ['title_pattern' => 'SPP {month} {year}'],
                [
                    'description' => 'Automated monthly tuition fee template for active academic year.',
                    'target_type' => 'academic_year',
                    'academic_year_id' => $activeYear->id,
                    'amount' => 750000,
                    'day_of_month' => 1,
                    'due_days_after' => 10,
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('Seeded Phase 3 data (Parent account, 5 subjects, schedules, sample grades, announcements, and recurring SPP template).');
    }
}
