<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    /**
     * Display the authenticated Teacher's teaching schedule or Student's class timetable.
     */
    public function index(): View
    {
        $user = Auth::user()->load('classroom.academicYear');

        if ($user->isTeacher()) {
            $schedules = Schedule::with(['classroom.academicYear', 'subject'])
                ->where('teacher_id', $user->id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->groupBy('day_of_week');

            $subtitle = 'Your weekly teaching timetable';
        } else {
            $schedules = $user->classroom_id
                ? Schedule::with(['subject', 'teacher'])
                    ->where('classroom_id', $user->classroom_id)
                    ->orderBy('day_of_week')
                    ->orderBy('start_time')
                    ->get()
                    ->groupBy('day_of_week')
                : collect();

            $subtitle = $user->classroom
                ? "Weekly timetable for {$user->classroom->name} ({$user->classroom->academicYear->name})"
                : 'No classroom assigned yet';
        }

        return view('schedules.index', compact('schedules', 'subtitle', 'user'));
    }
}
