<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassroomRequest;
use App\Http\Requests\Admin\SyncClassroomStudentsRequest;
use App\Http\Requests\Admin\UpdateClassroomRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use App\Services\ClassroomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    public function __construct(
        private ClassroomService $classroomService,
    ) {}

    /**
     * Display a listing of all classrooms with filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Classroom::class);

        $request->validate([
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'grade_level' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Classroom::with(['academicYear', 'homeroomTeacher'])
            ->withCount('students');

        // Filter by academic year
        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        // Filter by grade level
        if ($request->filled('grade_level')) {
            $query->where('grade_level', $request->grade_level);
        }

        // Search by classroom name or homeroom teacher name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('homeroomTeacher', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        $classrooms = $query->orderBy('grade_level')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $academicYears = AcademicYear::orderByDesc('is_active')
            ->latest('start_date')
            ->get();

        $gradeLevels = Classroom::select('grade_level')
            ->distinct()
            ->orderBy('grade_level')
            ->pluck('grade_level');

        return view('admin.classrooms.index', compact('classrooms', 'academicYears', 'gradeLevels'));
    }

    /**
     * Show the form for creating a new classroom.
     */
    public function create(): View
    {
        $this->authorize('create', Classroom::class);

        $academicYears = AcademicYear::orderByDesc('is_active')
            ->latest('start_date')
            ->get();

        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))
            ->orderBy('name')
            ->get();

        return view('admin.classrooms.create', compact('academicYears', 'teachers'));
    }

    /**
     * Store a newly created classroom.
     */
    public function store(StoreClassroomRequest $request): RedirectResponse
    {
        $this->authorize('create', Classroom::class);

        Classroom::create($request->validated());

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'Classroom created successfully.');
    }

    /**
     * Display the specified classroom and its enrolled students.
     */
    public function show(Classroom $classroom): View
    {
        $this->authorize('view', $classroom);

        $classroom->load([
            'academicYear',
            'homeroomTeacher',
            'students' => fn ($q) => $q->orderBy('name'),
        ]);

        // Load all students so admin can assign or unassign from this classroom
        $allStudents = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->with('classroom')
            ->orderBy('name')
            ->get();

        $enrolledStudentIds = $classroom->students->pluck('id')->all();

        return view('admin.classrooms.show', compact('classroom', 'allStudents', 'enrolledStudentIds'));
    }

    /**
     * Show the form for editing the specified classroom.
     */
    public function edit(Classroom $classroom): View
    {
        $this->authorize('update', $classroom);

        $academicYears = AcademicYear::orderByDesc('is_active')
            ->latest('start_date')
            ->get();

        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))
            ->orderBy('name')
            ->get();

        return view('admin.classrooms.edit', compact('classroom', 'academicYears', 'teachers'));
    }

    /**
     * Update the specified classroom.
     */
    public function update(UpdateClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $this->authorize('update', $classroom);

        $classroom->update($request->validated());

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'Classroom updated successfully.');
    }

    /**
     * Remove the specified classroom (soft delete).
     */
    public function destroy(Classroom $classroom): RedirectResponse
    {
        $this->authorize('delete', $classroom);

        // Prevent deletion if students are still enrolled in this classroom
        if ($classroom->students()->exists()) {
            return back()->with('error',
                "Cannot delete {$classroom->name}: there are still students enrolled in this classroom. Reassign them first.");
        }

        $classroom->delete();

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'Classroom deleted successfully.');
    }

    /**
     * Synchronize the students assigned to the specified classroom.
     */
    public function syncStudents(SyncClassroomStudentsRequest $request, Classroom $classroom): RedirectResponse
    {
        $this->authorize('manageStudents', $classroom);

        $this->classroomService->syncStudents(
            $classroom,
            $request->validated('student_ids', []),
        );

        return redirect()->route('admin.classrooms.show', $classroom)
            ->with('success', "Student roster for {$classroom->name} updated successfully.");
    }
}
