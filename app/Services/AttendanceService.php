<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use App\Notifications\AttendanceAlertNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Store attendance records for multiple students on a given date.
     *
     * @param  array<int, array{student_id: int, status: string, notes: string|null}>  $attendances
     *
     * @throws ValidationException
     */
    public function storeAttendance(array $attendances, int $teacherId, string $date): void
    {
        $errors = [];
        $time = now()->format('H:i:s');

        // Validate all students exist and have student role
        foreach ($attendances as $index => $entry) {
            $student = User::find($entry['student_id']);

            if (! $student || ! $student->isStudent()) {
                $errors["attendances.{$index}.student_id"] = 'Invalid student selected.';

                continue;
            }

            // Check for duplicate attendance
            $exists = Attendance::where('student_id', $entry['student_id'])
                ->where('date', $date)
                ->exists();

            if ($exists) {
                $errors["attendances.{$index}.student_id"] =
                    "Attendance for {$student->name} on this date has already been recorded.";
            }
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        // Store all records in a transaction
        $createdRecords = [];
        DB::transaction(function () use ($attendances, $teacherId, $date, $time, &$createdRecords) {
            foreach ($attendances as $entry) {
                $createdRecords[] = Attendance::create([
                    'student_id' => $entry['student_id'],
                    'teacher_id' => $teacherId,
                    'date' => $date,
                    'time' => $time,
                    'status' => $entry['status'],
                    'notes' => $entry['notes'] ?? null,
                ]);
            }
        });

        // Notify students and linked parents immediately when marked Absent or Sick
        foreach ($createdRecords as $record) {
            if (in_array($record->status, [AttendanceStatus::Absent, AttendanceStatus::Sick], true)) {
                $record->loadMissing('student.parents');
                $notification = new AttendanceAlertNotification($record);
                $record->student?->notify($notification);

                foreach ($record->student?->parents ?? [] as $parent) {
                    $parent->notify($notification);
                }
            }
        }
    }

    /**
     * Get attendance summary stats for a student.
     *
     * @return array{totalRecords: int, presentCount: int, absentCount: int, attendancePercentage: float}
     */
    public function getStudentStats(int $studentId): array
    {
        $totalRecords = Attendance::where('student_id', $studentId)->count();
        $presentCount = Attendance::where('student_id', $studentId)
            ->where('status', AttendanceStatus::Present)
            ->count();
        $absentCount = Attendance::where('student_id', $studentId)
            ->where('status', AttendanceStatus::Absent)
            ->count();

        $attendancePercentage = $totalRecords > 0
            ? round(($presentCount / $totalRecords) * 100, 1)
            : 0;

        return compact('totalRecords', 'presentCount', 'absentCount', 'attendancePercentage');
    }

    /**
     * Calculate attendance percentage for a student.
     * Formula: (present records / total records) × 100, rounded to 1 decimal.
     */
    public function getAttendancePercentage(int $studentId): float
    {
        return $this->getStudentStats($studentId)['attendancePercentage'];
    }
}
