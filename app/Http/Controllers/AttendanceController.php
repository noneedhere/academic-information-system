<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService,
    ) {}

    /**
     * Display a listing of the teacher's attendance records with filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Attendance::class);

        $request->validate([
            'date_from' => ['nullable', 'date', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:present,sick,permission,absent'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $user = Auth::user();

        $query = Attendance::where('teacher_id', $user->id)
            ->with('student.classroom');

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by classroom
        if ($request->filled('classroom_id')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('classroom_id', $request->classroom_id);
            });
        }

        // Filter by student name
        if ($request->filled('search')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%');
            });
        }

        $attendances = $query->latest('date')
            ->latest('time')
            ->paginate(15)
            ->withQueryString();

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();

        return view('attendance.index', compact('attendances', 'classrooms'));
    }

    /**
     * Show the form for creating new attendance records (bulk form).
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Attendance::class);

        $request->validate([
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $studentsQuery = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->with('classroom');

        if ($request->filled('classroom_id')) {
            $studentsQuery->where('classroom_id', $request->classroom_id);
        }

        $students = $studentsQuery->orderBy('name')->get();

        $classrooms = Classroom::with('academicYear')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $selectedClassroomId = $request->input('classroom_id');

        return view('attendance.create', compact('students', 'classrooms', 'selectedClassroomId'));
    }

    /**
     * Store newly created attendance records.
     */
    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $this->authorize('create', Attendance::class);

        $this->attendanceService->storeAttendance(
            $request->validated('attendances'),
            Auth::id(),
            $request->validated('date'),
        );

        return redirect()->route('attendance.index')
            ->with('success', 'Attendance records saved successfully.');
    }

    /**
     * Show the form for editing an attendance record.
     * Teachers can only edit their own records.
     */
    public function edit(Attendance $attendance): View
    {
        $this->authorize('update', $attendance);

        $attendance->load('student');

        return view('attendance.edit', compact('attendance'));
    }

    /**
     * Update the specified attendance record.
     * Only status and notes can be changed (not student or date).
     */
    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $this->authorize('update', $attendance);

        $validated = $request->validate([
            'status' => ['required', 'in:present,sick,permission,absent'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance->update($validated);

        return redirect()->route('attendance.index')
            ->with('success', 'Attendance record updated successfully.');
    }
}
