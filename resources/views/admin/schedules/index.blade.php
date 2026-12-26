<x-layouts.app :title="'Class Schedules'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Class Schedules</h1>
                <p class="page-subtitle">Manage weekly classroom timetables and teacher assignments</p>
            </div>
            <a href="{{ route('admin.schedules.create') }}" class="btn-primary">Add Schedule</a>
        </div>
    </div>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('admin.schedules.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="form-group">
                <label for="classroom_id" class="form-label">Classroom</label>
                <select id="classroom_id" name="classroom_id" class="form-select">
                    <option value="">All Classrooms</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" {{ request('classroom_id') == $classroom->id ? 'selected' : '' }}>
                            {{ $classroom->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="day_of_week" class="form-label">Day</label>
                <select id="day_of_week" name="day_of_week" class="form-select">
                    <option value="">All Days</option>
                    @foreach (App\Models\Schedule::DAYS as $num => $day)
                        <option value="{{ $num }}" {{ request('day_of_week') == $num ? 'selected' : '' }}>{{ $day }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="teacher_id" class="form-label">Teacher</label>
                <select id="teacher_id" name="teacher_id" class="form-select">
                    <option value="">All Teachers</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" {{ request('teacher_id') == $teacher->id ? 'selected' : '' }}>{{ $teacher->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if (request()->hasAny(['classroom_id', 'day_of_week', 'teacher_id']))
                    <a href="{{ route('admin.schedules.index') }}" class="btn-ghost">Clear</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Day & Time</th>
                        <th>Classroom</th>
                        <th>Subject</th>
                        <th>Teacher</th>
                        <th>Room</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td class="whitespace-nowrap">
                                <p class="font-medium text-gray-900">{{ $schedule->dayName() }}</p>
                                <p class="text-xs font-mono text-gray-500">{{ substr($schedule->start_time, 0, 5) }} – {{ substr($schedule->end_time, 0, 5) }}</p>
                            </td>
                            <td><span class="badge-sky">{{ $schedule->classroom?->name ?? '—' }}</span></td>
                            <td>
                                <p class="font-medium text-gray-900">{{ $schedule->subject?->name ?? '—' }}</p>
                                <p class="text-xs font-mono text-gray-400">{{ $schedule->subject?->code }}</p>
                            </td>
                            <td class="text-sm text-gray-700">{{ $schedule->teacher?->name ?? '—' }}</td>
                            <td class="text-sm text-gray-500">{{ $schedule->room ?? '—' }}</td>
                            <td class="text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.schedules.edit', $schedule) }}" class="btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm text-red-600 hover:bg-red-50"
                                                data-confirm="Delete this schedule entry?">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-gray-400">No schedules configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($schedules->hasPages())
        <div class="pagination-wrapper mt-6">{{ $schedules->links() }}</div>
    @endif
</x-layouts.app>
