<x-layouts.app :title="'Edit Schedule'">
    <div class="page-header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Edit Schedule</h1>
                <p class="page-subtitle">Update weekly schedule slot</p>
            </div>
            <a href="{{ route('admin.schedules.index') }}" class="btn-secondary">Back to Schedules</a>
        </div>
    </div>

    <div class="max-w-2xl">
        <x-card title="Schedule Details">
            <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" data-loading class="space-y-5">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="classroom_id" class="form-label">Classroom</label>
                        <select id="classroom_id" name="classroom_id" required class="form-select">
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" {{ old('classroom_id', $schedule->classroom_id) == $classroom->id ? 'selected' : '' }}>
                                    {{ $classroom->name }} ({{ $classroom->academicYear->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select id="subject_id" name="subject_id" required class="form-select">
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" {{ old('subject_id', $schedule->subject_id) == $subject->id ? 'selected' : '' }}>
                                    {{ $subject->code }} — {{ $subject->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('subject_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="teacher_id" class="form-label">Teacher</label>
                        <select id="teacher_id" name="teacher_id" required class="form-select">
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" {{ old('teacher_id', $schedule->teacher_id) == $teacher->id ? 'selected' : '' }}>
                                    {{ $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('teacher_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="day_of_week" class="form-label">Day</label>
                        <select id="day_of_week" name="day_of_week" required class="form-select">
                            @foreach (App\Models\Schedule::DAYS as $num => $day)
                                <option value="{{ $num }}" {{ old('day_of_week', $schedule->day_of_week) == $num ? 'selected' : '' }}>{{ $day }}</option>
                            @endforeach
                        </select>
                        @error('day_of_week') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="form-group">
                        <label for="start_time" class="form-label">Start Time</label>
                        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', substr($schedule->start_time, 0, 5)) }}" required class="form-input">
                        @error('start_time') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="end_time" class="form-label">End Time</label>
                        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', substr($schedule->end_time, 0, 5)) }}" required class="form-input">
                        @error('end_time') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="room" class="form-label">Room</label>
                        <input id="room" type="text" name="room" value="{{ old('room', $schedule->room) }}" class="form-input">
                        @error('room') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="btn-primary">Update Schedule</button>
                    <a href="{{ route('admin.schedules.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
