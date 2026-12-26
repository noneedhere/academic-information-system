<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\SubjectAttendance;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubjectAttendanceController extends Controller
{
    /**
     * Teacher: show bulk per-subject session attendance form for a schedule slot.
     */
    public function create(Request $request, Schedule $schedule): View
    {
        abort_unless(Auth::user()->isAdmin() || $schedule->teacher_id === Auth::id(), 403);

        $date = $request->query('date', today()->toDateString());
        $schedule->load(['classroom.academicYear', 'subject', 'teacher']);

        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->where('classroom_id', $schedule->classroom_id)
            ->orderBy('name')
            ->get();

        $existing = SubjectAttendance::where('schedule_id', $schedule->id)
            ->whereDate('date', $date)
            ->get()
            ->keyBy('student_id');

        return view('subject-attendance.create', compact('schedule', 'date', 'students', 'existing'));
    }

    /**
     * Teacher: store or update per-subject session attendance for a schedule & date.
     */
    public function store(Request $request, Schedule $schedule): RedirectResponse
    {
        abort_unless(Auth::user()->isAdmin() || $schedule->teacher_id === Auth::id(), 403);

        $validated = $request->validate([
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'attendances' => ['required', 'array', 'min:1'],
            'attendances.*.student_id' => ['required', 'integer', 'exists:users,id'],
            'attendances.*.status' => ['required', 'in:present,late,sick,permission,absent'],
            'attendances.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $date = $validated['date'];
        $teacherId = Auth::id();

        DB::transaction(function () use ($schedule, $date, $teacherId, $validated): void {
            foreach ($validated['attendances'] as $entry) {
                $existing = SubjectAttendance::where('schedule_id', $schedule->id)
                    ->where('student_id', (int) $entry['student_id'])
                    ->whereDate('date', $date)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'teacher_id' => $teacherId,
                        'status' => $entry['status'],
                        'notes' => $entry['notes'] ?? null,
                    ]);
                } else {
                    SubjectAttendance::create([
                        'schedule_id' => $schedule->id,
                        'student_id' => (int) $entry['student_id'],
                        'teacher_id' => $teacherId,
                        'date' => $date,
                        'status' => $entry['status'],
                        'notes' => $entry['notes'] ?? null,
                    ]);
                }
            }
        });

        return redirect()->route('subject-attendance.create', ['schedule' => $schedule->id, 'date' => $date])
            ->with('success', "Subject attendance for {$schedule->subject?->name} ({$date}) saved successfully.");
    }

    /**
     * Student: view personal per-subject attendance history and breakdown by subject.
     */
    public function studentIndex(Request $request): View
    {
        $student = Auth::user();

        $allRecords = SubjectAttendance::with(['schedule.subject', 'teacher'])
            ->where('student_id', $student->id)
            ->latest('date')
            ->get();

        // Compute attendance rate per subject
        $subjectBreakdown = $allRecords
            ->groupBy(fn (SubjectAttendance $r) => $r->schedule?->subject_id ?? 0)
            ->map(function ($items): array {
                $subject = $items->first()?->schedule?->subject;
                $total = $items->count();
                $attended = $items->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])->count();

                return [
                    'subject' => $subject?->name ?? 'Unknown',
                    'code' => $subject?->code ?? '—',
                    'total' => $total,
                    'attended' => $attended,
                    'absent' => $items->where('status', AttendanceStatus::Absent)->count(),
                    'rate' => $total > 0 ? round(($attended / $total) * 100, 1) : 0.0,
                ];
            })
            ->values();

        $records = SubjectAttendance::with(['schedule.subject', 'teacher'])
            ->where('student_id', $student->id)
            ->latest('date')
            ->paginate(15);

        return view('student.subject-attendance.index', compact('records', 'subjectBreakdown'));
    }
}
