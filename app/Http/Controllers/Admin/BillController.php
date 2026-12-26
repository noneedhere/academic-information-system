<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBillRequest;
use App\Http\Requests\Admin\StoreBulkBillRequest;
use App\Http\Requests\Admin\UpdateBillRequest;
use App\Models\AcademicYear;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BillReminderNotification;
use App\Services\AuditLogService;
use App\Services\BillService;
use App\Services\ReportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillController extends Controller
{
    public function __construct(
        private BillService $billService,
        private ReportExportService $reportExportService,
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Display a listing of all bills with filters.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Bill::class);

        $bills = $this->buildFilteredQuery($request)
            ->latest('due_date')
            ->paginate(20)
            ->withQueryString();

        // Get students and classrooms for filter dropdowns
        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->orderBy('name')
            ->get();

        $classrooms = Classroom::with('academicYear')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('admin.bills.index', compact('bills', 'students', 'classrooms'));
    }

    /**
     * Export filtered bills to CSV or PDF.
     */
    public function export(Request $request, string $format): StreamedResponse|Response
    {
        $this->authorize('viewAny', Bill::class);

        $bills = $this->buildFilteredQuery($request)
            ->latest('due_date')
            ->get();

        $timestamp = now()->format('Y-m-d');

        if ($format === 'csv') {
            return $this->reportExportService->exportBillsCsv(
                $bills,
                "siakad-bills-report-{$timestamp}.csv",
            );
        }

        $summary = [];
        if ($request->filled('status')) {
            $summary['Status'] = BillStatus::from($request->status)->label();
        }
        if ($request->filled('classroom_id')) {
            $classroom = Classroom::find($request->classroom_id);
            if ($classroom) {
                $summary['Classroom'] = $classroom->name;
            }
        }
        if ($request->filled('student_id')) {
            $student = User::find($request->student_id);
            if ($student) {
                $summary['Student'] = $student->name;
            }
        }
        if ($request->filled('search')) {
            $summary['Search'] = $request->search;
        }

        return $this->reportExportService->exportBillsPdf(
            $bills,
            $summary,
            "siakad-bills-report-{$timestamp}.pdf",
        );
    }

    /**
     * Validate filter params and build the filtered bills query.
     *
     * @return Builder<Bill>
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $request->validate([
            'status' => ['nullable', 'in:paid,partial,unpaid'],
            'student_id' => ['nullable', 'integer', 'exists:users,id'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Bill::with('student.classroom');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->filled('classroom_id')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('classroom_id', $request->classroom_id);
            });
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->search.'%');
        }

        return $query;
    }

    /**
     * Show the form for creating a new bill.
     */
    public function create(): View
    {
        $this->authorize('create', Bill::class);

        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->orderBy('name')
            ->get();

        return view('admin.bills.create', compact('students'));
    }

    /**
     * Store a newly created bill.
     */
    public function store(StoreBillRequest $request): RedirectResponse
    {
        $this->authorize('create', Bill::class);

        $bill = Bill::create($request->validated());
        $bill->load('student');

        $bill->student?->notify(new BillReminderNotification($bill, 'created'));

        $this->auditLogService->record(
            'bill.created',
            $bill,
            "Created bill '{$bill->title}' ({$bill->formattedAmount()}) for {$bill->student?->name}.",
            ['amount' => (string) $bill->amount, 'due_date' => $bill->due_date->format('Y-m-d')],
        );

        return redirect()->route('admin.bills.index')
            ->with('success', 'Bill created successfully.');
    }

    /**
     * Show the form for generating bills in bulk.
     */
    public function createBulk(): View
    {
        $this->authorize('create', Bill::class);

        $classrooms = Classroom::with('academicYear')
            ->withCount('students')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        $academicYears = AcademicYear::orderByDesc('is_active')
            ->latest('start_date')
            ->get();

        $gradeLevels = $classrooms->pluck('grade_level')
            ->unique()
            ->sort()
            ->values();

        // Precompute student counts per target for instant client-side estimate
        $classroomCounts = $classrooms->pluck('students_count', 'id')->all();

        $academicYearCounts = [];
        foreach ($academicYears as $year) {
            $academicYearCounts[$year->id] = $classrooms
                ->where('academic_year_id', $year->id)
                ->sum('students_count');
        }

        $gradeLevelCounts = [];
        foreach ($gradeLevels as $level) {
            $gradeLevelCounts['all'][$level] = $classrooms
                ->where('grade_level', $level)
                ->sum('students_count');

            foreach ($academicYears as $year) {
                $gradeLevelCounts[$year->id][$level] = $classrooms
                    ->where('academic_year_id', $year->id)
                    ->where('grade_level', $level)
                    ->sum('students_count');
            }
        }

        $totalStudentsCount = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->count();

        $activeAcademicYear = $academicYears->firstWhere('is_active', true);

        return view('admin.bills.bulk-create', compact(
            'classrooms',
            'academicYears',
            'gradeLevels',
            'classroomCounts',
            'academicYearCounts',
            'gradeLevelCounts',
            'totalStudentsCount',
            'activeAcademicYear',
        ));
    }

    /**
     * Generate bills in bulk for targeted students.
     */
    public function storeBulk(StoreBulkBillRequest $request): RedirectResponse
    {
        $this->authorize('create', Bill::class);

        $result = $this->billService->generateBulkBills($request->validated());

        $created = $result['created'];
        $skipped = $result['skipped'];

        if ($created === 0 && $skipped > 0) {
            return redirect()->route('admin.bills.index')
                ->with('info', "No new bills were created — all {$skipped} targeted ".Str::plural('student', $skipped).' already had this bill.');
        }

        $message = "Generated {$created} ".Str::plural('bill', $created).' successfully.';
        if ($skipped > 0) {
            $message .= " ({$skipped} ".Str::plural('duplicate', $skipped).' skipped.)';
        }

        return redirect()->route('admin.bills.index')
            ->with('success', $message);
    }

    /**
     * Show the form for editing the specified bill.
     */
    public function edit(Bill $bill): View
    {
        $this->authorize('update', $bill);

        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->orderBy('name')
            ->get();

        return view('admin.bills.edit', compact('bill', 'students'));
    }

    /**
     * Update the specified bill.
     */
    public function update(UpdateBillRequest $request, Bill $bill): RedirectResponse
    {
        $this->authorize('update', $bill);

        $bill->update($request->validated());
        $bill->load('student');

        $this->auditLogService->record(
            'bill.updated',
            $bill,
            "Updated bill '{$bill->title}' ({$bill->formattedAmount()}) for {$bill->student?->name}.",
            ['amount' => (string) $bill->amount, 'status' => $bill->status->value],
        );

        return redirect()->route('admin.bills.index')
            ->with('success', 'Bill updated successfully.');
    }

    /**
     * Remove the specified bill (soft delete).
     */
    public function destroy(Bill $bill): RedirectResponse
    {
        $this->authorize('delete', $bill);

        $bill->load('student');
        $title = $bill->title;
        $studentName = $bill->student?->name;

        $bill->delete();

        $this->auditLogService->record(
            'bill.deleted',
            $bill,
            "Deleted bill '{$title}' for {$studentName}.",
        );

        return redirect()->route('admin.bills.index')
            ->with('success', 'Bill deleted successfully.');
    }

    /**
     * Toggle the bill's payment status between paid and unpaid.
     */
    public function toggleStatus(Bill $bill): RedirectResponse
    {
        $this->authorize('toggleStatus', $bill);

        $this->billService->toggleStatus($bill);

        $newStatus = $bill->fresh()->status->label();

        return back()->with('success', "Bill status changed to {$newStatus}.");
    }
}
