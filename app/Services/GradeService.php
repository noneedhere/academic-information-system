<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Subject;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class GradeService
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Upsert grades in bulk for students in a classroom & subject for a given semester.
     *
     * @param  array<int, array{student_id: int|string, assignment_score: numeric, midterm_score: numeric, final_score: numeric, notes?: string|null}>  $entries
     */
    public function storeBulkGrades(
        User $teacher,
        Classroom $classroom,
        Subject $subject,
        int $semester,
        array $entries,
    ): int {
        $saved = 0;

        DB::transaction(function () use ($teacher, $classroom, $subject, $semester, $entries, &$saved): void {
            foreach ($entries as $entry) {
                $assignment = (float) $entry['assignment_score'];
                $midterm = (float) $entry['midterm_score'];
                $final = (float) $entry['final_score'];
                $finalGrade = Grade::computeFinalGrade($assignment, $midterm, $final);
                $letter = Grade::computeLetterGrade($finalGrade);

                Grade::updateOrCreate(
                    [
                        'student_id' => (int) $entry['student_id'],
                        'subject_id' => $subject->id,
                        'academic_year_id' => $classroom->academic_year_id,
                        'semester' => $semester,
                    ],
                    [
                        'classroom_id' => $classroom->id,
                        'teacher_id' => $teacher->id,
                        'assignment_score' => $assignment,
                        'midterm_score' => $midterm,
                        'final_score' => $final,
                        'final_grade' => $finalGrade,
                        'letter_grade' => $letter,
                        'notes' => isset($entry['notes']) && trim((string) $entry['notes']) !== '' ? trim((string) $entry['notes']) : null,
                    ]
                );

                $saved++;
            }
        });

        $this->auditLogService->record(
            'grades.recorded',
            $classroom,
            "{$teacher->name} saved {$saved} grade(s) for {$subject->name} in {$classroom->name} (Semester {$semester}).",
            [
                'classroom' => $classroom->name,
                'subject' => $subject->name,
                'semester' => $semester,
                'count' => $saved,
            ],
            $teacher->id,
        );

        return $saved;
    }

    /**
     * Render and download a student's official E-Report Card PDF for a given academic year & semester.
     */
    public function downloadReportCardPdf(User $student, ?AcademicYear $academicYear, int $semester): Response
    {
        $student->load(['classroom.academicYear', 'classroom.homeroomTeacher']);
        $academicYear ??= $student->classroom?->academicYear ?? AcademicYear::current();

        $gradesQuery = Grade::with(['subject', 'teacher'])
            ->where('student_id', $student->id)
            ->where('semester', $semester);

        if ($academicYear) {
            $gradesQuery->where('academic_year_id', $academicYear->id);
        }

        $grades = $gradesQuery->orderBy('subject_id')->get();
        $averageScore = $grades->isNotEmpty() ? round((float) $grades->avg('final_grade'), 2) : 0.0;

        $attendanceQuery = Attendance::where('student_id', $student->id);
        if ($academicYear) {
            $attendanceQuery->whereBetween('date', [
                $academicYear->start_date->toDateString(),
                $academicYear->end_date->toDateString(),
            ]);
        }
        $attendances = $attendanceQuery->get();

        $attendanceSummary = [
            'present' => $attendances->where('status', AttendanceStatus::Present)->count(),
            'late' => $attendances->where('status', AttendanceStatus::Late)->count(),
            'sick' => $attendances->where('status', AttendanceStatus::Sick)->count(),
            'permission' => $attendances->where('status', AttendanceStatus::Permission)->count(),
            'absent' => $attendances->where('status', AttendanceStatus::Absent)->count(),
        ];

        $pdf = Pdf::loadView('exports.report-card-pdf', [
            'student' => $student,
            'academicYear' => $academicYear,
            'semester' => $semester,
            'grades' => $grades,
            'averageScore' => $averageScore,
            'averageLetter' => $grades->isNotEmpty() ? Grade::computeLetterGrade($averageScore) : '—',
            'attendanceSummary' => $attendanceSummary,
            'printedAt' => now()->format('d M Y, H:i'),
        ])->setPaper('a4', 'portrait');

        $safeSlug = str_replace('/', '-', $academicYear?->name ?? 'all');

        return $pdf->download("report-card-{$student->username}-{$safeSlug}-S{$semester}.pdf");
    }
}
