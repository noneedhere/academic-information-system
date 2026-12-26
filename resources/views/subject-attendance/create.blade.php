<x-layouts.app :title="'Subject Attendance'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="page-title">{{ $schedule->subject?->name }} — Session Attendance</h1>
                    <span class="badge-sky">{{ $schedule->classroom?->name }}</span>
                </div>
                <p class="page-subtitle">
                    {{ $schedule->dayName() }}, {{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}
                    @if ($schedule->room) · Room {{ $schedule->room }} @endif
                </p>
            </div>
            <a href="{{ route('schedule.index') }}" class="btn-secondary">Back to Schedule</a>
        </div>
    </div>

    {{-- Date Picker --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('subject-attendance.create', $schedule) }}" class="flex flex-wrap items-end gap-3">
            <div class="form-group">
                <label for="date_select" class="form-label">Session Date</label>
                <input id="date_select" type="date" name="date" value="{{ $date }}" class="form-input">
            </div>
            <button type="submit" class="btn-secondary">Load Date</button>
        </form>
    </x-card>

    @if ($students->isEmpty())
        <x-card>
            <div class="text-center py-10 text-gray-400">No students enrolled in {{ $schedule->classroom?->name }}.</div>
        </x-card>
    @else
        <form method="POST" action="{{ route('subject-attendance.store', $schedule) }}" data-loading>
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">

            <x-card title="Classroom Roster ({{ $students->count() }} Students)" :padding="false">
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="w-12">#</th>
                                <th>Student</th>
                                <th class="w-44">Status</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $idx => $student)
                                @php
                                    $record = $existing->get($student->id);
                                @endphp
                                <tr>
                                    <td class="text-xs font-mono text-gray-400">{{ $idx + 1 }}</td>
                                    <td>
                                        <input type="hidden" name="attendances[{{ $idx }}][student_id]" value="{{ $student->id }}">
                                        <p class="font-medium text-gray-900">{{ $student->name }}</p>
                                        <p class="text-xs text-gray-400">{{ '@' . $student->username }}</p>
                                    </td>
                                    <td>
                                        <select name="attendances[{{ $idx }}][status]" required class="form-select text-sm">
                                            @foreach (App\Enums\AttendanceStatus::cases() as $status)
                                                <option value="{{ $status->value }}"
                                                    {{ old("attendances.{$idx}.status", $record?->status?->value ?? 'present') === $status->value ? 'selected' : '' }}>
                                                    {{ $status->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="attendances[{{ $idx }}][notes]"
                                               value="{{ old("attendances.{$idx}.notes", $record?->notes) }}"
                                               class="form-input text-sm" placeholder="Optional notes...">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <div class="mt-6">
                <button type="submit" class="btn-primary">Save Subject Attendance</button>
            </div>
        </form>
    @endif
</x-layouts.app>
