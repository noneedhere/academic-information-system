<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Role;
use App\Models\Subject;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\GradeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function __construct(
        private GradeService $gradeService,
        private AssignmentService $assignmentService,
    ) {}

    /**
     * Teacher: display gradebook selector and bulk grade entry table.
     */
    public function index(Request $request): View
    {
        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();

        $selectedClassroomId = $request->query('classroom_id', $classrooms->first()?->id);
        $selectedSubjectId = $request->query('subject_id', $subjects->first()?->id);
        $selectedSemester = (int) $request->query('semester', 1);

        $selectedClassroom = $selectedClassroomId ? $classrooms->firstWhere('id', (int) $selectedClassroomId) : null;
        $selectedSubject = $selectedSubjectId ? $subjects->firstWhere('id', (int) $selectedSubjectId) : null;

        $students = collect();
        $existingGrades = collect();
        $lmsAssignmentAverages = [];

        if ($selectedClassroom && $selectedSubject) {
            $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
                ->where('classroom_id', $selectedClassroom->id)
                ->orderBy('name')
                ->get();

            $existingGrades = Grade::where('classroom_id', $selectedClassroom->id)
                ->where('subject_id', $selectedSubject->id)
                ->where('academic_year_id', $selectedClassroom->academic_year_id)
                ->where('semester', $selectedSemester)
                ->get()
                ->keyBy('student_id');

            $lmsAssignmentAverages = $this->assignmentService->getStudentAssignmentAverages(
                $selectedClassroom->id,
                $selectedSubject->id,
            );
        }

        return view('grades.index', compact(
            'classrooms',
            'subjects',
            'selectedClassroom',
            'selectedSubject',
            'selectedSemester',
            'students',
            'existingGrades',
            'lmsAssignmentAverages',
        ));
    }

    /**
     * Teacher: save bulk grades for a classroom, subject, and semester.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'semester' => ['required', 'integer', 'in:1,2'],
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.student_id' => ['required', 'integer', 'exists:users,id'],
            'grades.*.assignment_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'grades.*.midterm_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'grades.*.final_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'grades.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        $subject = Subject::findOrFail($validated['subject_id']);

        $saved = $this->gradeService->storeBulkGrades(
            Auth::user(),
            $classroom,
            $subject,
            (int) $validated['semester'],
            $validated['grades'],
        );

        return redirect()->route('grades.index', [
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'semester' => $validated['semester'],
        ])->with('success', "Saved {$saved} student grade(s) for {$subject->name}.");
    }

    /**
     * Student: view personal grades and E-Report summary.
     */
    public function studentIndex(Request $request): View
    {
        $student = Auth::user()->load('classroom.academicYear');
        $semester = (int) $request->query('semester', 1);
        $academicYear = $student->classroom?->academicYear ?? AcademicYear::current();

        $gradesQuery = Grade::with(['subject', 'teacher'])
            ->where('student_id', $student->id)
            ->where('semester', $semester);

        if ($academicYear) {
            $gradesQuery->where('academic_year_id', $academicYear->id);
        }

        $grades = $gradesQuery->orderBy('subject_id')->get();
        $averageScore = $grades->isNotEmpty() ? round((float) $grades->avg('final_grade'), 2) : 0.0;
        $averageLetter = $grades->isNotEmpty() ? Grade::computeLetterGrade($averageScore) : '—';

        return view('student.grades.index', compact(
            'student',
            'academicYear',
            'semester',
            'grades',
            'averageScore',
            'averageLetter',
        ));
    }

    /**
     * Download official Report Card PDF (accessible by student, linked parent, teacher, or head admin).
     */
    public function downloadReportCard(Request $request, User $student): Response
    {
        $user = Auth::user();
        $allowed = $user->isAdmin()
            || $user->isTeacher()
            || ($user->isStudent() && $user->id === $student->id)
            || ($user->isParent() && $user->children()->where('users.id', $student->id)->exists());

        abort_unless($allowed, 403);

        $semester = (int) $request->query('semester', 1);
        $semester = in_array($semester, [1, 2], true) ? $semester : 1;

        $academicYear = $request->filled('academic_year_id')
            ? AcademicYear::find($request->query('academic_year_id'))
            : ($student->classroom?->academicYear ?? AcademicYear::current());

        return $this->gradeService->downloadReportCardPdf($student, $academicYear, $semester);
    }
}
