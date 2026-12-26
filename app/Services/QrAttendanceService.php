<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QrAttendanceService
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Start a new live QR attendance session for a teacher.
     *
     * @param  array{classroom_id?: int|string|null, date: string, late_after: string, duration_minutes: int|string}  $data
     */
    public function startSession(User $teacher, array $data): AttendanceSession
    {
        $classroomId = ! empty($data['classroom_id']) ? (int) $data['classroom_id'] : null;
        $duration = max(5, min(240, (int) $data['duration_minutes']));

        // Close any existing active session by this teacher for the same classroom & date
        AttendanceSession::where('teacher_id', $teacher->id)
            ->where('classroom_id', $classroomId)
            ->whereDate('date', $data['date'])
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $lateAfter = strlen($data['late_after']) === 5
            ? $data['late_after'].':00'
            : $data['late_after'];

        $session = AttendanceSession::create([
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroomId,
            'date' => $data['date'],
            'late_after' => $lateAfter,
            'secret' => bin2hex(random_bytes(32)),
            'expires_at' => now()->addMinutes($duration),
            'is_active' => true,
        ]);

        $session->load('classroom');

        $this->auditLogService->record(
            'qr_session.started',
            $session,
            "{$teacher->name} opened a live QR attendance session"
                .($session->classroom ? " for {$session->classroom->name}" : ' (All Students)')
                ." on {$session->date->format('d M Y')}.",
            [
                'classroom' => $session->classroom?->name ?? 'All',
                'late_after' => $lateAfter,
                'duration_minutes' => $duration,
            ],
            $teacher->id,
        );

        return $session;
    }

    /**
     * Close an active QR attendance session.
     */
    public function closeSession(AttendanceSession $session, User $actor): void
    {
        $session->update(['is_active' => false]);

        $this->auditLogService->record(
            'qr_session.closed',
            $session,
            "{$actor->name} closed QR attendance session #{$session->id}.",
            [],
            $actor->id,
        );
    }

    /**
     * Record a student's attendance via a dynamic QR token.
     *
     * @throws ValidationException
     */
    public function checkIn(User $student, AttendanceSession $session, string $token): Attendance
    {
        if (! $session->isOpen()) {
            throw ValidationException::withMessages([
                'token' => 'This QR attendance session has expired or been closed.',
            ]);
        }

        if ($session->classroom_id !== null && $student->classroom_id !== $session->classroom_id) {
            throw ValidationException::withMessages([
                'session_id' => 'This QR session is restricted to a different classroom.',
            ]);
        }

        if (! $session->verifyToken($token)) {
            throw ValidationException::withMessages([
                'token' => 'Invalid or expired QR code. Please scan the latest code shown by your teacher.',
            ]);
        }

        $dateStr = $session->date->format('Y-m-d');
        $alreadyRecorded = Attendance::where('student_id', $student->id)
            ->whereDate('date', $dateStr)
            ->exists();

        if ($alreadyRecorded) {
            throw ValidationException::withMessages([
                'token' => 'Your attendance for this date has already been recorded.',
            ]);
        }

        $nowTime = now()->format('H:i:s');
        $isLate = $nowTime > $session->late_after;
        $status = $isLate ? AttendanceStatus::Late : AttendanceStatus::Present;
        $shortLateAfter = Str::substr($session->late_after, 0, 5);

        return Attendance::create([
            'student_id' => $student->id,
            'teacher_id' => $session->teacher_id,
            'date' => $dateStr,
            'time' => $nowTime,
            'status' => $status->value,
            'notes' => $isLate
                ? "[QR Check-In] Late (after {$shortLateAfter})"
                : '[QR Check-In] On time',
        ]);
    }
}
