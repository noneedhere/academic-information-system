<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\Material;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\SubjectAttendance;
use App\Models\User;
use Illuminate\Database\Seeder;

class PhaseFourSeeder extends Seeder
{
    /**
     * Seed Phase 4 LMS demo data: Learning Materials, Digital Assignments,
     * a graded student submission (for Gradebook LMS sync), and Subject Attendance.
     */
    public function run(): void
    {
        $activeYear = AcademicYear::current();
        $classX1 = $activeYear
            ? Classroom::where('academic_year_id', $activeYear->id)->where('name', 'X IPA 1')->first()
            : Classroom::where('name', 'X IPA 1')->first();

        $math = Subject::where('code', 'MAT-10')->first();
        $physics = Subject::where('code', 'FIS-10')->first();
        $informatics = Subject::where('code', 'INF-10')->first();

        $demoTeacher = User::where('email', 'teacher@siakad.test')->first();
        $demoStudent = User::where('email', 'student@siakad.test')->first();

        if (! $classX1 || ! $math || ! $demoTeacher) {
            return;
        }

        // 1. Sample Learning Materials
        $materials = [
            [
                'subject_id' => $math->id,
                'title' => 'Chapter 1: Quadratic Equations & Factorization Guide',
                'description' => 'Comprehensive lecture notes covering factoring, completing the square, and the quadratic formula with worked examples.',
                'external_url' => 'https://www.khanacademy.org/math/algebra/x2f8bb11595b61c86:quadratic-functions-equations',
            ],
            [
                'subject_id' => $physics?->id ?? $math->id,
                'title' => 'Newtonian Mechanics — Lab Reference Sheet',
                'description' => 'Equations of motion, free-body diagram checklist, and experimental error guidelines.',
                'external_url' => 'https://openstax.org/details/books/college-physics-2e',
            ],
            [
                'subject_id' => $informatics?->id ?? $math->id,
                'title' => 'Introduction to Algorithms & Flowcharts',
                'description' => 'Step-by-step problem decomposition and pseudocode exercises for Semester 1.',
                'external_url' => 'https://cs50.harvard.edu/x/',
            ],
        ];

        foreach ($materials as $item) {
            Material::updateOrCreate(
                [
                    'classroom_id' => $classX1->id,
                    'subject_id' => $item['subject_id'],
                    'title' => $item['title'],
                ],
                [
                    'teacher_id' => $demoTeacher->id,
                    'description' => $item['description'],
                    'external_url' => $item['external_url'],
                ]
            );
        }

        // 2. Sample Digital Assignments
        $gradedAssignment = Assignment::updateOrCreate(
            [
                'classroom_id' => $classX1->id,
                'subject_id' => $math->id,
                'title' => 'Problem Set 1: Linear & Quadratic Systems',
            ],
            [
                'teacher_id' => $demoTeacher->id,
                'instructions' => 'Solve questions 1–5 from the Chapter 1 worksheet. Show every algebraic step clearly in your text response or attach a scanned PDF.',
                'due_at' => now()->addDays(3)->setTime(23, 59),
                'max_score' => 100,
            ]
        );

        Assignment::updateOrCreate(
            [
                'classroom_id' => $classX1->id,
                'subject_id' => $informatics?->id ?? $math->id,
                'title' => 'Lab Task 2: Pseudocode for Student Grade Calculator',
            ],
            [
                'teacher_id' => $demoTeacher->id,
                'instructions' => 'Write clear pseudocode that accepts Assignment, Midterm, and Final Exam scores and prints the weighted average and letter grade (A–E).',
                'due_at' => now()->addDays(7)->setTime(23, 59),
                'max_score' => 100,
            ]
        );

        // 3. Sample Graded Submission so LMS → Gradebook Sync is immediately demonstrable
        if ($demoStudent) {
            AssignmentSubmission::updateOrCreate(
                [
                    'assignment_id' => $gradedAssignment->id,
                    'student_id' => $demoStudent->id,
                ],
                [
                    'answer_text' => '1. x^2 - 5x + 6 = (x - 2)(x - 3) => x = 2 or x = 3. Full steps submitted for all 5 problems.',
                    'submitted_at' => now()->subDay(),
                    'is_late' => false,
                    'score' => 92.00,
                    'feedback' => 'Clear and accurate algebraic steps. Great work!',
                    'graded_by' => $demoTeacher->id,
                    'graded_at' => now()->subHours(6),
                ]
            );
        }

        // 4. Sample Per-Subject Session Attendance for X IPA 1 Mathematics schedule
        $mathSchedule = Schedule::where('classroom_id', $classX1->id)
            ->where('subject_id', $math->id)
            ->first();

        if ($mathSchedule) {
            $students = User::where('classroom_id', $classX1->id)->get();
            $sessionDate = today()->subDay()->toDateString();

            foreach ($students as $index => $student) {
                $existing = SubjectAttendance::where('schedule_id', $mathSchedule->id)
                    ->where('student_id', $student->id)
                    ->whereDate('date', $sessionDate)
                    ->first();

                $status = $index === 0 ? AttendanceStatus::Present->value : ($index % 4 === 0 ? AttendanceStatus::Late->value : AttendanceStatus::Present->value);

                if ($existing) {
                    $existing->update([
                        'teacher_id' => $demoTeacher->id,
                        'status' => $status,
                    ]);
                } else {
                    SubjectAttendance::create([
                        'schedule_id' => $mathSchedule->id,
                        'student_id' => $student->id,
                        'teacher_id' => $demoTeacher->id,
                        'date' => $sessionDate,
                        'status' => $status,
                        'notes' => $status === AttendanceStatus::Late->value ? 'Arrived 10 minutes after bell' : null,
                    ]);
                }
            }
        }

        $this->command->info('Seeded Phase 4 LMS data (materials, digital assignments, graded submission, and per-subject attendance).');
    }
}
