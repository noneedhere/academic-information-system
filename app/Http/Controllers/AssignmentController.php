<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\Subject;
use App\Models\User;
use App\Services\AssignmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(
        private AssignmentService $assignmentService,
    ) {}

    /**
     * Teacher / Head Admin: list assignments with submission counts.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Assignment::class);

        $user = Auth::user();
        $query = Assignment::with(['classroom', 'subject', 'teacher'])
            ->withCount('submissions');

        if ($user->isTeacher()) {
            $query->where('teacher_id', $user->id);
        }

        if ($request->filled('classroom_id')) {
            $query->where('classroom_id', $request->classroom_id);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        $assignments = $query->latest('due_at')->paginate(15)->withQueryString();
        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();

        return view('assignments.index', compact('assignments', 'classrooms', 'subjects'));
    }

    /**
     * Teacher: show create assignment form.
     */
    public function create(): View
    {
        $this->authorize('create', Assignment::class);

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();

        return view('assignments.create', compact('classrooms', 'subjects'));
    }

    /**
     * Teacher: store new assignment and notify classroom students.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Assignment::class);

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:200'],
            'instructions' => ['required', 'string', 'max:5000'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,ppt,pptx,zip,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->assignmentService->createAssignment(
            Auth::user(),
            $validated,
            $request->file('attachment'),
        );

        return redirect()->route('assignments.index')
            ->with('success', 'Assignment published and students notified.');
    }

    /**
     * Teacher / Head Admin: inspect assignment submissions and grade inline.
     */
    public function show(Assignment $assignment): View
    {
        $this->authorize('view', $assignment);

        $assignment->load(['classroom.academicYear', 'subject', 'teacher', 'submissions.student']);

        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->where('classroom_id', $assignment->classroom_id)
            ->orderBy('name')
            ->get();

        $submissionsByStudent = $assignment->submissions->keyBy('student_id');

        return view('assignments.show', compact('assignment', 'students', 'submissionsByStudent'));
    }

    /**
     * Teacher / Head Admin: grade a student's submission.
     */
    public function grade(Request $request, AssignmentSubmission $submission): RedirectResponse
    {
        $submission->load('assignment');
        $this->authorize('grade', $submission->assignment);

        $maxScore = $submission->assignment->max_score;
        $validated = $request->validate([
            'score' => ['required', 'numeric', 'min:0', "max:{$maxScore}"],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->assignmentService->gradeSubmission(
            $submission,
            Auth::user(),
            (float) $validated['score'],
            $validated['feedback'] ?? null,
        );

        return back()->with('success', 'Submission graded and student notified.');
    }

    /**
     * Teacher / Head Admin: delete an assignment and its attachment.
     */
    public function destroy(Assignment $assignment): RedirectResponse
    {
        $this->authorize('delete', $assignment);

        if ($assignment->attachment_path) {
            Storage::disk('public')->delete($assignment->attachment_path);
        }

        $assignment->delete();

        return redirect()->route('assignments.index')
            ->with('success', 'Assignment deleted.');
    }

    /**
     * Student: list classroom assignments with personal submission status.
     */
    public function studentIndex(Request $request): View
    {
        $student = Auth::user()->load('classroom');

        $assignments = $student->classroom_id
            ? Assignment::with(['subject', 'teacher', 'submissions' => fn ($q) => $q->where('student_id', $student->id)])
                ->where('classroom_id', $student->classroom_id)
                ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->subject_id))
                ->latest('due_at')
                ->paginate(15)
                ->withQueryString()
            : Assignment::whereRaw('1 = 0')->paginate(15);

        $subjects = Subject::orderBy('name')->get();

        return view('student.assignments.index', compact('assignments', 'subjects', 'student'));
    }

    /**
     * Student: view assignment details, submit answer/file, or inspect graded feedback.
     */
    public function studentShow(Assignment $assignment): View
    {
        $this->authorize('view', $assignment);

        $assignment->load(['subject', 'teacher', 'classroom']);
        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', Auth::id())
            ->first();

        return view('student.assignments.show', compact('assignment', 'submission'));
    }

    /**
     * Student: submit or update an assignment answer/file.
     */
    public function submit(Request $request, Assignment $assignment): RedirectResponse
    {
        $this->authorize('view', $assignment);

        $validated = $request->validate([
            'answer_text' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,zip,jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $submission = $this->assignmentService->submitAnswer(
            Auth::user(),
            $assignment,
            $validated['answer_text'] ?? null,
            $request->file('file'),
        );

        $msg = $submission->is_late
            ? 'Assignment submitted (marked Late — past due date).'
            : 'Assignment submitted successfully on time!';

        return redirect()->route('student.assignments.show', $assignment)
            ->with('success', $msg);
    }
}
