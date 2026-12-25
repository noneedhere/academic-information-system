<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeaveRequestRequest;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function __construct(
        private LeaveRequestService $leaveRequestService,
    ) {}

    /**
     * Display the authenticated student's leave requests.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LeaveRequest::class);

        $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'type' => ['nullable', 'in:sick,permission'],
        ]);

        $query = LeaveRequest::where('student_id', Auth::id())
            ->with('reviewer');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $leaveRequests = $query->latest('date')
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('student.leave-requests.index', compact('leaveRequests'));
    }

    /**
     * Show the form to submit a new leave request.
     */
    public function create(): View
    {
        $this->authorize('create', LeaveRequest::class);

        return view('student.leave-requests.create');
    }

    /**
     * Store a newly submitted leave request.
     */
    public function store(StoreLeaveRequestRequest $request): RedirectResponse
    {
        $this->authorize('create', LeaveRequest::class);

        $this->leaveRequestService->submit(
            Auth::user(),
            $request->validated(),
            $request->file('attachment'),
        );

        return redirect()->route('student.leave-requests.index')
            ->with('success', 'Leave request submitted successfully and awaiting review.');
    }

    /**
     * Cancel and remove a pending leave request.
     */
    public function destroy(LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->authorize('delete', $leaveRequest);

        $this->leaveRequestService->cancel($leaveRequest);

        return redirect()->route('student.leave-requests.index')
            ->with('success', 'Leave request cancelled.');
    }
}
