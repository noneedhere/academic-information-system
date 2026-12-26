<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use App\Services\ReportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(
        private ReportExportService $reportExportService,
    ) {}

    /**
     * Display a listing of all attendance records with filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Attendance::class);

        $attendances = $this->buildFilteredQuery($request)
            ->latest('date')
            ->latest('time')
            ->paginate(20)
            ->withQueryString();

        // Get teachers and classrooms for filter dropdowns
        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))
            ->orderBy('name')
            ->get();

        $classrooms = Classroom::with('academicYear')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('admin.attendance.index', compact('attendances', 'teachers', 'classrooms'));
    }

    /**
     * Export filtered attendance records to CSV or PDF.
     */
    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $this->authorize('viewAny', Attendance::class);

        $attendances = $this->buildFilteredQuery($request)
            ->latest('date')
            ->latest('time')
            ->get();

        $timestamp = now()->format('Y-m-d');

        if ($format === 'csv') {
            return $this->reportExportService->exportAttendanceCsv(
                $attendances,
                "siakad-attendance-report-{$timestamp}.csv",
            );
        }

        return $this->reportExportService->exportAttendancePdf(
            $attendances,
            $this->buildFilterSummary($request),
            'System Attendance Report',
            "siakad-attendance-report-{$timestamp}.pdf",
        );
    }

    /**
     * Validate filter params and build the filtered attendance query.
     *
     * @return Builder<Attendance>
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $request->validate([
            'date_from' => ['nullable', 'date', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:present,late,sick,permission,absent'],
            'search' => ['nullable', 'string', 'max:100'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $query = Attendance::with(['student.classroom', 'teacher']);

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
            $search = $request->search;
            $query->whereHas('student', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }
        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        return $query;
    }

    /**
     * Build a human-readable summary of active filters for PDF headers.
     *
     * @return array<string, string>
     */
    private function buildFilterSummary(Request $request): array
    {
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
        if ($request->filled('teacher_id')) {
            $teacher = User::find($request->teacher_id);
            if ($teacher) {
                $summary['Teacher'] = $teacher->name;
            }
        }
        if ($request->filled('search')) {
            $summary['Search'] = $request->search;
        }

        return $summary;
    }
}
