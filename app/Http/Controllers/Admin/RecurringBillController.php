<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\RecurringBillTemplate;
use App\Services\BillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RecurringBillController extends Controller
{
    public function __construct(
        private BillService $billService,
    ) {}

    public function index(): View
    {
        $this->authorize('create', Bill::class);

        $templates = RecurringBillTemplate::with(['classroom', 'academicYear'])
            ->orderByDesc('is_active')
            ->latest()
            ->paginate(15);

        return view('admin.recurring-bills.index', compact('templates'));
    }

    public function create(): View
    {
        $this->authorize('create', Bill::class);

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $academicYears = AcademicYear::orderByDesc('is_active')->latest('start_date')->get();
        $gradeLevels = $classrooms->pluck('grade_level')->unique()->sort()->values();

        return view('admin.recurring-bills.create', compact('classrooms', 'academicYears', 'gradeLevels'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Bill::class);

        $validated = $request->validate([
            'title_pattern' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'target_type' => ['required', 'in:classroom,grade_level,academic_year,all_students'],
            'classroom_id' => ['required_if:target_type,classroom', 'nullable', 'integer', Rule::exists('classrooms', 'id')->whereNull('deleted_at')],
            'grade_level' => ['required_if:target_type,grade_level', 'nullable', 'string', 'max:50'],
            'academic_year_id' => ['required_if:target_type,academic_year', 'nullable', 'integer', 'exists:academic_years,id'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'day_of_month' => ['required', 'integer', 'between:1,28'],
            'due_days_after' => ['required', 'integer', 'between:1,60'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        RecurringBillTemplate::create([
            'title_pattern' => trim($validated['title_pattern']),
            'description' => $validated['description'] ?? null,
            'target_type' => $validated['target_type'],
            'classroom_id' => $validated['target_type'] === 'classroom' ? $validated['classroom_id'] : null,
            'grade_level' => $validated['target_type'] === 'grade_level' ? $validated['grade_level'] : null,
            'academic_year_id' => in_array($validated['target_type'], ['academic_year', 'grade_level'], true) ? ($validated['academic_year_id'] ?? null) : null,
            'amount' => $validated['amount'],
            'day_of_month' => $validated['day_of_month'],
            'due_days_after' => $validated['due_days_after'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('admin.recurring-bills.index')
            ->with('success', 'Recurring bill template created successfully.');
    }

    public function toggle(RecurringBillTemplate $recurringBill): RedirectResponse
    {
        $this->authorize('create', Bill::class);

        $recurringBill->update(['is_active' => ! $recurringBill->is_active]);

        return back()->with('success', 'Template status updated.');
    }

    public function runNow(RecurringBillTemplate $recurringBill): RedirectResponse
    {
        $this->authorize('create', Bill::class);

        $now = now();
        $result = $this->billService->generateBulkBills([
            'target_type' => $recurringBill->target_type,
            'classroom_id' => $recurringBill->classroom_id,
            'grade_level' => $recurringBill->grade_level,
            'academic_year_id' => $recurringBill->academic_year_id,
            'title' => $recurringBill->renderTitle($now),
            'description' => $recurringBill->description,
            'amount' => $recurringBill->amount,
            'due_date' => $now->copy()->addDays($recurringBill->due_days_after)->toDateString(),
            'status' => 'unpaid',
            'skip_duplicates' => true,
        ]);

        $recurringBill->update(['last_generated_month' => $now->format('Y-m')]);

        return back()->with('success', "Generated {$result['created']} bill(s) for {$now->format('F Y')} ({$result['skipped']} skipped).");
    }

    public function destroy(RecurringBillTemplate $recurringBill): RedirectResponse
    {
        $this->authorize('create', Bill::class);

        $recurringBill->delete();

        return redirect()->route('admin.recurring-bills.index')
            ->with('success', 'Recurring bill template deleted.');
    }
}
