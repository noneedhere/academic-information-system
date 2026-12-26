<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Schedule::class);

        $request->validate([
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'day_of_week' => ['nullable', 'integer', 'between:1,6'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $query = Schedule::with(['classroom.academicYear', 'subject', 'teacher']);

        if ($request->filled('classroom_id')) {
            $query->where('classroom_id', $request->classroom_id);
        }
        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', $request->day_of_week);
        }
        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        $schedules = $query->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))->orderBy('name')->get();

        return view('admin.schedules.index', compact('schedules', 'classrooms', 'teachers'));
    }

    public function create(): View
    {
        $this->authorize('create', Schedule::class);

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))->orderBy('name')->get();

        return view('admin.schedules.create', compact('classrooms', 'subjects', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Schedule::class);

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        Schedule::create([
            'classroom_id' => $validated['classroom_id'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $validated['teacher_id'],
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'room' => $validated['room'] ?? null,
        ]);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Schedule entry created successfully.');
    }

    public function edit(Schedule $schedule): View
    {
        $this->authorize('update', $schedule);

        $classrooms = Classroom::with('academicYear')->orderBy('grade_level')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))->orderBy('name')->get();

        return view('admin.schedules.edit', compact('schedule', 'classrooms', 'subjects', 'teachers'));
    }

    public function update(Request $request, Schedule $schedule): RedirectResponse
    {
        $this->authorize('update', $schedule);

        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:50'],
        ]);

        $schedule->update([
            'classroom_id' => $validated['classroom_id'],
            'subject_id' => $validated['subject_id'],
            'teacher_id' => $validated['teacher_id'],
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'room' => $validated['room'] ?? null,
        ]);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Schedule updated successfully.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $this->authorize('delete', $schedule);

        $schedule->delete();

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Schedule deleted successfully.');
    }
}
