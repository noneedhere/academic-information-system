<?php

namespace App\Http\Controllers;

use App\Enums\LeaveRequestStatus;
use App\Http\Requests\ReviewLeaveRequestRequest;
use App\Models\Classroom;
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
     * Display leave requests for Teachers and Head Admins to review.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', LeaveRequest::class);

        $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'type' => ['nullable', 'in:sick,permission'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = LeaveRequest::with(['student.classroom', 'reviewer']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('classroom_id')) {
            $query->whereHas('student', fn ($q) => $q->where('classroom_id', $request->classroom_id));
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $leaveRequests = $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('date')
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $pendingCount = LeaveRequest::where('status', LeaveRequestStatus::Pending)->count();

        $classrooms = Classroom::with('academicYear')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('leave-requests.index', compact('leaveRequests', 'pendingCount', 'classrooms'));
    }

    /**
     * Approve or reject a pending leave request.
     */
    public function review(ReviewLeaveRequestRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->authorize('review', $leaveRequest);

        $decision = $request->validated('decision');
        $reviewNotes = $request->validated('review_notes');

        if ($decision === 'approve') {
            $this->leaveRequestService->approve($leaveRequest, Auth::user(), $reviewNotes);

            return back()->with('success', 'Leave request approved and synced to student attendance.');
        }

        $this->leaveRequestService->reject($leaveRequest, Auth::user(), $reviewNotes);

        return back()->with('success', 'Leave request rejected.');
    }
}
