<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Classroom;
use App\Services\QrAttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QrAttendanceController extends Controller
{
    public function __construct(
        private QrAttendanceService $qrAttendanceService,
    ) {}

    /**
     * Teacher: list QR attendance sessions and show start-session form.
     */
    public function index(): View
    {
        $sessions = AttendanceSession::where('teacher_id', Auth::id())
            ->with('classroom')
            ->latest()
            ->paginate(10);

        $classrooms = Classroom::with('academicYear')
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('attendance.qr.index', compact('sessions', 'classrooms'));
    }

    /**
     * Teacher: start a new live QR attendance session.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'late_after' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:240'],
        ]);

        $session = $this->qrAttendanceService->startSession(Auth::user(), $validated);

        return redirect()->route('attendance.qr.show', $session)
            ->with('success', 'Live QR attendance session started.');
    }

    /**
     * Teacher: display the live rotating QR projection screen.
     */
    public function show(AttendanceSession $session): View
    {
        abort_unless($session->teacher_id === Auth::id() || Auth::user()->isAdmin(), 403);

        $session->load(['classroom.academicYear', 'teacher']);
        $token = $session->generateToken();
        $checkinUrl = route('student.qr-checkin.form', [
            'session' => $session->id,
            'token' => $token,
        ]);

        $checkedIn = $this->getSessionCheckIns($session);

        return view('attendance.qr.show', compact('session', 'token', 'checkinUrl', 'checkedIn'));
    }

    /**
     * Teacher: JSON endpoint polled every few seconds for live rotating token & check-in list.
     */
    public function live(AttendanceSession $session): JsonResponse
    {
        abort_unless($session->teacher_id === Auth::id() || Auth::user()->isAdmin(), 403);

        $isOpen = $session->isOpen();
        $token = $isOpen ? $session->generateToken() : null;
        $checkinUrl = $isOpen
            ? route('student.qr-checkin.form', ['session' => $session->id, 'token' => $token])
            : null;

        $records = $this->getSessionCheckIns($session)->map(fn (Attendance $a): array => [
            'id' => $a->id,
            'student_name' => $a->student?->name ?? '—',
            'classroom' => $a->student?->classroom?->name ?? 'Unassigned',
            'time' => $a->time,
            'status' => $a->status->value,
            'status_label' => $a->status->label(),
            'status_color' => $a->status->color(),
        ]);

        return response()->json([
            'is_open' => $isOpen,
            'token' => $token,
            'checkin_url' => $checkinUrl,
            'seconds_remaining' => $isOpen ? $session->secondsUntilRotation() : 0,
            'checked_in_count' => $records->count(),
            'records' => $records,
        ]);
    }

    /**
     * Teacher: close an active QR attendance session.
     */
    public function close(AttendanceSession $session): RedirectResponse
    {
        abort_unless($session->teacher_id === Auth::id() || Auth::user()->isAdmin(), 403);

        $this->qrAttendanceService->closeSession($session, Auth::user());

        return redirect()->route('attendance.qr.show', $session)
            ->with('success', 'QR attendance session closed.');
    }

    /**
     * Student: show QR / code check-in page.
     */
    public function studentForm(Request $request): View
    {
        $student = Auth::user();

        $activeSessions = AttendanceSession::where('is_active', true)
            ->where('expires_at', '>', now())
            ->where(function ($q) use ($student): void {
                $q->whereNull('classroom_id');
                if ($student->classroom_id) {
                    $q->orWhere('classroom_id', $student->classroom_id);
                }
            })
            ->with(['classroom', 'teacher'])
            ->latest()
            ->get();

        $prefilledSessionId = $request->query('session');
        $prefilledToken = $request->query('token');

        return view('student.qr-checkin', compact('activeSessions', 'prefilledSessionId', 'prefilledToken'));
    }

    /**
     * Student: submit QR token to check in.
     */
    public function studentCheckIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'integer', 'exists:attendance_sessions,id'],
            'token' => ['required', 'string', 'max:32'],
        ]);

        $session = AttendanceSession::findOrFail($validated['session_id']);
        $attendance = $this->qrAttendanceService->checkIn(Auth::user(), $session, $validated['token']);

        return redirect()->route('student.attendance.index')
            ->with('success', "QR Check-In successful! Status recorded as {$attendance->status->label()} at {$attendance->time}.");
    }

    /**
     * Fetch check-in attendance rows matching a QR session's teacher, date, and optional classroom.
     */
    private function getSessionCheckIns(AttendanceSession $session)
    {
        $query = Attendance::with('student.classroom')
            ->where('teacher_id', $session->teacher_id)
            ->whereDate('date', $session->date->format('Y-m-d'));

        if ($session->classroom_id) {
            $query->whereHas('student', fn ($q) => $q->where('classroom_id', $session->classroom_id));
        }

        return $query->latest('time')->get();
    }
}
