<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Bill;
use App\Models\Grade;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentPortalController extends Controller
{
    public function __construct(
        private AttendanceService $attendanceService,
    ) {}

    /**
     * View a linked child's attendance history and statistics.
     */
    public function attendance(User $student): View
    {
        $this->authorizeChild($student);

        $student->load('classroom.academicYear');
        $attendances = Attendance::with('teacher')
            ->where('student_id', $student->id)
            ->latest('date')
            ->latest('time')
            ->paginate(15);

        $stats = $this->attendanceService->getStudentStats($student->id);

        return view('parent.attendance', array_merge(compact('student', 'attendances'), $stats));
    }

    /**
     * View a linked child's tuition/fee bills with online payment and receipt access.
     */
    public function bills(User $student): View
    {
        $this->authorizeChild($student);

        $student->load('classroom.academicYear');
        $bills = Bill::with('latestPayment')
            ->where('student_id', $student->id)
            ->latest('due_date')
            ->paginate(15);

        $unpaidAmount = Bill::where('student_id', $student->id)->where('status', 'unpaid')->sum('amount');
        $paidAmount = Bill::where('student_id', $student->id)->where('status', 'paid')->sum('amount');

        return view('parent.bills', compact('student', 'bills', 'unpaidAmount', 'paidAmount'));
    }

    /**
     * View a linked child's grades, class schedule, and E-Report PDF download.
     */
    public function grades(Request $request, User $student): View
    {
        $this->authorizeChild($student);

        $student->load('classroom.academicYear');
        $semester = (int) $request->query('semester', 1);
        $academicYear = $student->classroom?->academicYear ?? AcademicYear::current();

        $gradesQuery = Grade::with(['subject', 'teacher'])
            ->where('student_id', $student->id)
            ->where('semester', $semester);

        if ($academicYear) {
            $gradesQuery->where('academic_year_id', $academicYear->id);
        }

        $grades = $gradesQuery->orderBy('subject_id')->get();
        $averageScore = $grades->isNotEmpty() ? round((float) $grades->avg('final_grade'), 2) : 0.0;
        $averageLetter = $grades->isNotEmpty() ? Grade::computeLetterGrade($averageScore) : '—';

        $schedules = $student->classroom_id
            ? Schedule::with(['subject', 'teacher'])
                ->where('classroom_id', $student->classroom_id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->groupBy('day_of_week')
            : collect();

        return view('parent.grades', compact(
            'student',
            'academicYear',
            'semester',
            'grades',
            'averageScore',
            'averageLetter',
            'schedules',
        ));
    }

    private function authorizeChild(User $student): void
    {
        $isLinked = Auth::user()->children()->where('users.id', $student->id)->exists();
        abort_unless($isLinked, 403, 'You can only view records for your linked children.');
    }
}
