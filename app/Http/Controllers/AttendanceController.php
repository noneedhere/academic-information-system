<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AttendanceAlertNotification;
use App\Services\AttendanceService;
use App\Services\AuditLogService;
use App\Services\ReportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService,
        private ReportExportService $reportExportService,
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Display a listing of the teacher's attendance records with filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Attendance::class);

        $attendances = $this->buildFilteredQuery($request)
            ->latest('date')
            ->latest('time')
            ->paginate(15)
            ->withQueryString();

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();

        return view('attendance.index', compact('attendances', 'classrooms'));
    }

    /**
     * Export the teacher's filtered attendance records to CSV or PDF.
     */
    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $this->authorize('viewAny', Attendance::class);

        $attendances = $this->buildFilteredQuery($request)
            ->with('teacher')
            ->latest('date')
            ->latest('time')
            ->get();

        $timestamp = now()->format('Y-m-d');

        if ($format === 'csv') {
            return $this->reportExportService->exportAttendanceCsv(
                $attendances,
                "my-attendance-report-{$timestamp}.csv",
            );
        }

        $summary = [];
        if ($request->filled('date_from') || $request->filled('date_to')) {
            $summary['Date Range'] = ($request->date_from ?? 'Start').' to '.($request->date_to ?? 'Present');
        }
        if ($request->filled('status')) {
            $summary['Status'] = AttendanceStatus::from($request->status)->label();
        }
        if ($request->filled('classroom_id')) {
            $classroom = Classroom::find($request->classroom_id);
            if ($classroom) {
                $summary['Classroom'] = $classroom->name;
            }
        }
        if ($request->filled('search')) {
            $summary['Search'] = $request->search;
        }
        $summary['Teacher'] = Auth::user()->name;

        return $this->reportExportService->exportAttendancePdf(
            $attendances,
            $summary,
            'Teacher Attendance Report',
            "my-attendance-report-{$timestamp}.pdf",
        );
    }

    /**
     * Validate filters and build the teacher-scoped attendance query.
     *
     * @return Builder<Attendance>
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $request->validate([
            'date_from' => ['nullable', 'date', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:present,late,sick,permission,absent'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Attendance::where('teacher_id', Auth::id())
            ->with('student.classroom');

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('classroom_id')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('classroom_id', $request->classroom_id);
            });
        }
        if ($request->filled('search')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%');
            });
        }

        return $query;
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
            'status' => ['required', 'in:present,late,sick,permission,absent'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $oldStatus = $attendance->status;
        $attendance->update($validated);
        $attendance->refresh()->loadMissing('student');

        $this->auditLogService->record(
            'attendance.updated',
            $attendance,
            "Updated attendance for {$attendance->student?->name} ({$attendance->date->format('d M Y')}) from {$oldStatus->label()} to {$attendance->status->label()}.",
            [
                'date' => $attendance->date->format('Y-m-d'),
                'from' => $oldStatus->value,
                'to' => $attendance->status->value,
            ],
        );

        if ($oldStatus !== $attendance->status && in_array($attendance->status, [AttendanceStatus::Absent, AttendanceStatus::Sick], true)) {
            $attendance->student?->notify(new AttendanceAlertNotification($attendance));
        }

        return redirect()->route('attendance.index')
            ->with('success', 'Attendance record updated successfully.');
    }
}
