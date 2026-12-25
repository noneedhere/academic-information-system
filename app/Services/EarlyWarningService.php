<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Bill;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EarlyWarningService
{
    /**
     * Threshold below which a student's attendance rate triggers an early warning.
     */
    public const MIN_ATTENDANCE_RATE = 75.0;

    /**
     * Number of unexcused absences in the last 30 days that triggers an early warning.
     */
    public const RECENT_ABSENCE_THRESHOLD = 2;

    /**
     * Identify students at attendance risk (rate < 75% or >= 2 recent unexcused absences).
     *
     * @param  array<int, int>|null  $classroomIds  Optional classroom scope (e.g. for a homeroom teacher)
     * @return array{total_at_risk: int, students: Collection<int, array<string, mixed>>}
     */
    public function getAttendanceRiskSummary(?array $classroomIds = null, int $limit = 6): array
    {
        [$periodStart, $periodEnd] = $this->resolveAcademicPeriod();
        $recentCutoff = today()->subDays(30);

        $studentsQuery = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->with('classroom');

        if ($classroomIds !== null && ! empty($classroomIds)) {
            $studentsQuery->whereIn('classroom_id', $classroomIds);
        }

        $students = $studentsQuery->get()->keyBy('id');

        if ($students->isEmpty()) {
            return ['total_at_risk' => 0, 'students' => collect()];
        }

        $attendances = Attendance::whereIn('student_id', $students->keys())
            ->whereBetween('date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->get()
            ->groupBy('student_id');

        $atRisk = collect();

        foreach ($attendances as $studentId => $records) {
            $total = $records->count();
            if ($total === 0) {
                continue;
            }

            $presentCount = $records->where('status', AttendanceStatus::Present)->count();
            $rate = round(($presentCount / $total) * 100, 1);

            $recentAbsences = $records
                ->filter(fn (Attendance $a) => $a->status === AttendanceStatus::Absent && $a->date->gte($recentCutoff))
                ->count();

            $reasons = [];
            if ($total >= 3 && $rate < self::MIN_ATTENDANCE_RATE) {
                $reasons[] = "Low attendance ({$rate}%)";
            }
            if ($recentAbsences >= self::RECENT_ABSENCE_THRESHOLD) {
                $reasons[] = "{$recentAbsences} absences (30d)";
            }

            if (! empty($reasons) && $students->has($studentId)) {
                $atRisk->push([
                    'student' => $students->get($studentId),
                    'attendance_rate' => $rate,
                    'recent_absences' => $recentAbsences,
                    'total_records' => $total,
                    'reasons' => $reasons,
                ]);
            }
        }

        $sorted = $atRisk->sortBy([
            ['recent_absences', 'desc'],
            ['attendance_rate', 'asc'],
        ])->values();

        return [
            'total_at_risk' => $sorted->count(),
            'students' => $sorted->take($limit),
        ];
    }

    /**
     * Summarize overdue unpaid bills for Head Admin financial risk monitoring.
     *
     * @return array{
     *     overdue_count: int,
     *     overdue_amount: float,
     *     bills: Collection<int, array{bill: Bill, days_overdue: int}>
     * }
     */
    public function getOverdueBillingSummary(int $limit = 6): array
    {
        $today = today();

        $overdueBills = Bill::with('student.classroom')
            ->where('status', BillStatus::Unpaid)
            ->whereDate('due_date', '<', $today->toDateString())
            ->orderBy('due_date')
            ->get();

        return [
            'overdue_count' => $overdueBills->count(),
            'overdue_amount' => (float) $overdueBills->sum('amount'),
            'bills' => $overdueBills->take($limit)->map(fn (Bill $bill): array => [
                'bill' => $bill,
                'days_overdue' => (int) $bill->due_date->diffInDays($today),
            ]),
        ];
    }

    /**
     * Count pending leave requests awaiting review.
     *
     * @param  array<int, int>|null  $classroomIds
     */
    public function getPendingLeaveRequestCount(?array $classroomIds = null): int
    {
        $query = LeaveRequest::where('status', LeaveRequestStatus::Pending);

        if ($classroomIds !== null && ! empty($classroomIds)) {
            $query->whereHas('student', fn ($q) => $q->whereIn('classroom_id', $classroomIds));
        }

        return $query->count();
    }

    /**
     * Resolve the active academic year boundaries (fallback to July–June).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveAcademicPeriod(): array
    {
        $activeYear = AcademicYear::current();
        if ($activeYear) {
            return [$activeYear->start_date, $activeYear->end_date];
        }

        $now = now();
        $start = $now->month >= 7
            ? Carbon::create($now->year, 7, 1)
            : Carbon::create($now->year - 1, 7, 1);

        return [$start, $start->copy()->addYear()->subDay()];
    }
}
