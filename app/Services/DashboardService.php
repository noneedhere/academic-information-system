<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardService
{
    public function __construct(
        private EarlyWarningService $earlyWarningService,
    ) {}

    /**
     * Get dashboard data for the authenticated user based on their role.
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $user = Auth::user();
        $common = $this->getCommonData($user);

        return match ($user->role->slug) {
            Role::STUDENT => array_merge($common, $this->getStudentData($user)),
            Role::TEACHER => array_merge($common, $this->getTeacherData($user)),
            Role::HEAD_ADMIN => array_merge($common, $this->getAdminData()),
            Role::PARENT => array_merge($common, $this->getParentData($user)),
        };
    }

    /**
     * Get common dashboard data (welcome message, date, etc.).
     *
     * @return array<string, mixed>
     */
    private function getCommonData(User $user): array
    {
        return [
            'user' => $user,
            'currentDate' => now()->translatedFormat('l, j F Y'),
            'roleName' => $user->role->name,
            'roleSlug' => $user->role->slug,
        ];
    }

    /**
     * Get student-specific dashboard data.
     *
     * @return array<string, mixed>
     */
    private function getStudentData(User $user): array
    {
        $now = now();

        // Academic year boundaries: prefer active AcademicYear record, fallback to July–June
        $activeAcademicYear = AcademicYear::current();

        if ($activeAcademicYear) {
            $academicYearStart = $activeAcademicYear->start_date;
            $academicYearEnd = $activeAcademicYear->end_date;
        } else {
            $academicYearStart = $now->month >= 7
                ? Carbon::create($now->year, 7, 1)
                : Carbon::create($now->year - 1, 7, 1);
            $academicYearEnd = $academicYearStart->copy()->addYear()->subDay();
        }

        // Single query: fetch ALL attendance records for this student in the academic year
        $allAttendances = Attendance::where('student_id', $user->id)
            ->whereBetween('date', [$academicYearStart, $academicYearEnd])
            ->get();

        // Today's attendance (filter from already-loaded collection)
        $todayAttendance = $allAttendances->firstWhere('date', today());

        // Overall stats (Present + Late count as attended days)
        $totalRecords = $allAttendances->count();
        $presentRecords = $allAttendances->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])->count();
        $attendancePercentage = $totalRecords > 0
            ? round(($presentRecords / $totalRecords) * 100, 1)
            : 0;

        // Monthly summary (group by month from the collection — no loop queries)
        $monthlySummary = $allAttendances
            ->groupBy(fn ($a) => $a->date->format('Y-m'))
            ->sortKeys()
            ->map(function ($monthRecords, $monthKey) {
                return [
                    'month' => Carbon::createFromFormat('Y-m', $monthKey)->format('F Y'),
                    'present' => $monthRecords->where('status', AttendanceStatus::Present)->count(),
                    'sick' => $monthRecords->where('status', AttendanceStatus::Sick)->count(),
                    'permission' => $monthRecords->where('status', AttendanceStatus::Permission)->count(),
                    'absent' => $monthRecords->where('status', AttendanceStatus::Absent)->count(),
                ];
            })
            ->values()
            ->toArray();

        // Calendar data for current month (filter from collection)
        $calendarData = $allAttendances
            ->filter(fn ($a) => $a->date->year === $now->year && $a->date->month === $now->month)
            ->mapWithKeys(fn ($a) => [$a->date->format('Y-m-d') => $a->status->value])
            ->toArray();

        return [
            'todayAttendance' => $todayAttendance,
            'totalRecords' => $totalRecords,
            'presentRecords' => $presentRecords,
            'attendancePercentage' => $attendancePercentage,
            'monthlySummary' => $monthlySummary,
            'calendarData' => $calendarData,
            'calendarMonth' => $now->format('F Y'),
            'calendarYear' => $now->year,
            'calendarMonthNum' => $now->month,
        ];

    }

    /**
     * Get teacher-specific dashboard data.
     *
     * @return array<string, mixed>
     */
    private function getTeacherData(User $user): array
    {
        $todayCount = Attendance::where('teacher_id', $user->id)
            ->where('date', today())
            ->count();

        $recentRecords = Attendance::where('teacher_id', $user->id)
            ->with('student')
            ->latest('date')
            ->latest('time')
            ->limit(5)
            ->get();

        $homeroomClassroomIds = $user->homeroomClassrooms()->pluck('id')->all();
        $attendanceRisk = $this->earlyWarningService->getAttendanceRiskSummary(
            ! empty($homeroomClassroomIds) ? $homeroomClassroomIds : null,
            5,
        );
        $pendingLeaveRequests = $this->earlyWarningService->getPendingLeaveRequestCount(
            ! empty($homeroomClassroomIds) ? $homeroomClassroomIds : null,
        );

        return [
            'todaySubmissions' => $todayCount,
            'recentRecords' => $recentRecords,
            'attendanceRisk' => $attendanceRisk,
            'pendingLeaveRequests' => $pendingLeaveRequests,
        ];
    }

    /**
     * Get head admin-specific dashboard data.
     *
     * @return array<string, mixed>
     */
    private function getAdminData(): array
    {
        $adminCount = User::whereHas('role', fn ($q) => $q->where('slug', Role::HEAD_ADMIN))->count();
        $teacherCount = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))->count();
        $studentCount = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))->count();

        $todayAttendanceCount = Attendance::where('date', today())->count();

        $paidBills = Bill::where('status', BillStatus::Paid)->count();
        $unpaidBills = Bill::where('status', BillStatus::Unpaid)->count();

        $activeAcademicYear = AcademicYear::current();
        $classroomCount = $activeAcademicYear
            ? Classroom::where('academic_year_id', $activeAcademicYear->id)->count()
            : Classroom::count();

        $attendanceRisk = $this->earlyWarningService->getAttendanceRiskSummary(null, 5);
        $overdueBilling = $this->earlyWarningService->getOverdueBillingSummary(5);
        $pendingLeaveRequests = $this->earlyWarningService->getPendingLeaveRequestCount();

        return [
            'adminCount' => $adminCount,
            'teacherCount' => $teacherCount,
            'studentCount' => $studentCount,
            'todayAttendanceCount' => $todayAttendanceCount,
            'paidBills' => $paidBills,
            'unpaidBills' => $unpaidBills,
            'activeAcademicYear' => $activeAcademicYear,
            'classroomCount' => $classroomCount,
            'attendanceRisk' => $attendanceRisk,
            'overdueBilling' => $overdueBilling,
            'pendingLeaveRequests' => $pendingLeaveRequests,
        ];
    }

    /**
     * Get parent/guardian dashboard overview for all linked children.
     *
     * @return array<string, mixed>
     */
    private function getParentData(User $parent): array
    {
        $children = $parent->children()
            ->with('classroom.academicYear')
            ->orderBy('name')
            ->get();

        $childrenSummaries = $children->map(function (User $child): array {
            $todayAttendance = Attendance::where('student_id', $child->id)
                ->whereDate('date', today()->toDateString())
                ->first();

            $totalAttendance = Attendance::where('student_id', $child->id)->count();
            $attendedCount = Attendance::where('student_id', $child->id)
                ->whereIn('status', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
                ->count();
            $attendanceRate = $totalAttendance > 0 ? round(($attendedCount / $totalAttendance) * 100, 1) : 0.0;

            $unpaidCount = Bill::where('student_id', $child->id)->where('status', BillStatus::Unpaid->value)->count();
            $unpaidAmount = (float) Bill::where('student_id', $child->id)->where('status', BillStatus::Unpaid->value)->sum('amount');

            $avgGrade = Grade::where('student_id', $child->id)->avg('final_grade');

            return [
                'student' => $child,
                'todayAttendance' => $todayAttendance,
                'attendanceRate' => $attendanceRate,
                'unpaidCount' => $unpaidCount,
                'unpaidAmount' => $unpaidAmount,
                'averageGrade' => $avgGrade !== null ? round((float) $avgGrade, 1) : null,
            ];
        });

        return [
            'childrenSummaries' => $childrenSummaries,
        ];
    }
}
