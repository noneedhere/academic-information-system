<?php

namespace App\Services;

use App\Enums\LeaveRequestStatus;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\LeaveRequestStatusNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LeaveRequestService
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Submit a new digital leave/sick request for a student.
     *
     * @param  array{date: string, type: string, reason: string}  $data
     *
     * @throws ValidationException
     */
    public function submit(User $student, array $data, ?UploadedFile $attachment = null): LeaveRequest
    {
        $duplicateExists = LeaveRequest::where('student_id', $student->id)
            ->whereDate('date', $data['date'])
            ->whereIn('status', [LeaveRequestStatus::Pending->value, LeaveRequestStatus::Approved->value])
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'date' => 'You already have a pending or approved leave request for this date.',
            ]);
        }

        $attachmentPath = $attachment?->store('leave-attachments', 'public');

        $leaveRequest = LeaveRequest::create([
            'student_id' => $student->id,
            'date' => $data['date'],
            'type' => $data['type'],
            'reason' => trim($data['reason']),
            'attachment_path' => $attachmentPath,
            'status' => LeaveRequestStatus::Pending,
        ]);

        $this->notifyReviewers($student, $leaveRequest);

        $this->auditLogService->record(
            'leave_request.submitted',
            $leaveRequest,
            "{$student->name} submitted a {$leaveRequest->type->label()} leave request for {$leaveRequest->date->format('d M Y')}.",
            [
                'date' => $leaveRequest->date->format('Y-m-d'),
                'type' => $leaveRequest->type->value,
            ],
            $student->id,
        );

        return $leaveRequest;
    }

    /**
     * Approve a pending leave request and automatically sync the student's attendance record.
     *
     * @throws ValidationException
     */
    public function approve(LeaveRequest $leaveRequest, User $reviewer, ?string $reviewNotes = null): LeaveRequest
    {
        if (! $leaveRequest->isPending()) {
            throw ValidationException::withMessages([
                'decision' => 'Only pending leave requests can be reviewed.',
            ]);
        }

        $cleanNotes = $reviewNotes !== null && trim($reviewNotes) !== '' ? trim($reviewNotes) : null;
        $attendanceStatus = $leaveRequest->type->toAttendanceStatus();

        DB::transaction(function () use ($leaveRequest, $reviewer, $cleanNotes, $attendanceStatus): void {
            $leaveRequest->update([
                'status' => LeaveRequestStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'review_notes' => $cleanNotes,
                'reviewed_at' => now(),
            ]);

            $attendanceNote = '[Approved '.$leaveRequest->type->label().'] '.$leaveRequest->reason;
            if (mb_strlen($attendanceNote) > 500) {
                $attendanceNote = mb_substr($attendanceNote, 0, 497).'...';
            }

            $existingAttendance = Attendance::where('student_id', $leaveRequest->student_id)
                ->whereDate('date', $leaveRequest->date->format('Y-m-d'))
                ->first();

            if ($existingAttendance) {
                $existingAttendance->update([
                    'teacher_id' => $reviewer->id,
                    'time' => now()->format('H:i:s'),
                    'status' => $attendanceStatus->value,
                    'notes' => $attendanceNote,
                ]);
            } else {
                Attendance::create([
                    'student_id' => $leaveRequest->student_id,
                    'teacher_id' => $reviewer->id,
                    'date' => $leaveRequest->date->format('Y-m-d'),
                    'time' => now()->format('H:i:s'),
                    'status' => $attendanceStatus->value,
                    'notes' => $attendanceNote,
                ]);
            }

            $leaveRequest->loadMissing('student');

            $this->auditLogService->record(
                'leave_request.approved',
                $leaveRequest,
                "Approved {$leaveRequest->type->label()} request for {$leaveRequest->student?->name} ({$leaveRequest->date->format('d M Y')}) and synced attendance.",
                [
                    'student_id' => $leaveRequest->student_id,
                    'date' => $leaveRequest->date->format('Y-m-d'),
                    'synced_status' => $attendanceStatus->value,
                ],
                $reviewer->id,
            );
        });

        $leaveRequest->load('student');
        $leaveRequest->student?->notify(new LeaveRequestStatusNotification($leaveRequest, 'approved'));

        return $leaveRequest;
    }

    /**
     * Reject a pending leave request.
     *
     * @throws ValidationException
     */
    public function reject(LeaveRequest $leaveRequest, User $reviewer, ?string $reviewNotes = null): LeaveRequest
    {
        if (! $leaveRequest->isPending()) {
            throw ValidationException::withMessages([
                'decision' => 'Only pending leave requests can be reviewed.',
            ]);
        }

        $cleanNotes = $reviewNotes !== null && trim($reviewNotes) !== '' ? trim($reviewNotes) : null;

        $leaveRequest->update([
            'status' => LeaveRequestStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'review_notes' => $cleanNotes,
            'reviewed_at' => now(),
        ]);

        $leaveRequest->loadMissing('student');

        $this->auditLogService->record(
            'leave_request.rejected',
            $leaveRequest,
            "Rejected {$leaveRequest->type->label()} request for {$leaveRequest->student?->name} ({$leaveRequest->date->format('d M Y')}).",
            [
                'student_id' => $leaveRequest->student_id,
                'date' => $leaveRequest->date->format('Y-m-d'),
                'review_notes' => $cleanNotes,
            ],
            $reviewer->id,
        );

        $leaveRequest->student?->notify(new LeaveRequestStatusNotification($leaveRequest, 'rejected'));

        return $leaveRequest;
    }

    /**
     * Cancel and remove a leave request along with any stored attachment.
     */
    public function cancel(LeaveRequest $leaveRequest): void
    {
        if ($leaveRequest->attachment_path) {
            Storage::disk('public')->delete($leaveRequest->attachment_path);
        }

        $leaveRequest->delete();
    }

    /**
     * Notify the student's homeroom teacher (or teachers/admins fallback) about a new leave request.
     */
    private function notifyReviewers(User $student, LeaveRequest $leaveRequest): void
    {
        $student->loadMissing('classroom.homeroomTeacher');

        $homeroomTeacher = $student->classroom?->homeroomTeacher;
        if ($homeroomTeacher) {
            $homeroomTeacher->notify(new LeaveRequestStatusNotification($leaveRequest, 'submitted'));

            return;
        }

        $fallbackReviewers = User::whereHas('role', fn ($q) => $q->whereIn('slug', [Role::TEACHER, Role::HEAD_ADMIN]))
            ->get();

        if ($fallbackReviewers->isNotEmpty()) {
            Notification::send($fallbackReviewers, new LeaveRequestStatusNotification($leaveRequest, 'submitted'));
        }
    }
}
