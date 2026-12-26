<x-layouts.app :title="'Add Schedule'">
    <div class="page-header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Add Schedule</h1>
                <p class="page-subtitle">Assign a subject and teacher to a classroom time slot</p>
            </div>
            <a href="{{ route('admin.schedules.index') }}" class="btn-secondary">Back to Schedules</a>
        </div>
    </div>

    <div class="max-w-2xl">
        <x-card title="Schedule Details">
            <form method="POST" action="{{ route('admin.schedules.store') }}" data-loading class="space-y-5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="classroom_id" class="form-label">Classroom</label>
                        <select id="classroom_id" name="classroom_id" required class="form-select">
                            <option value="">Select classroom</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" {{ old('classroom_id') == $classroom->id ? 'selected' : '' }}>
                                    {{ $classroom->name }} ({{ $classroom->academicYear->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select id="subject_id" name="subject_id" required class="form-select">
                            <option value="">Select subject</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" {{ old('subject_id') == $subject->id ? 'selected' : '' }}>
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
                            <option value="">Select teacher</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" {{ old('teacher_id') == $teacher->id ? 'selected' : '' }}>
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
                                <option value="{{ $num }}" {{ old('day_of_week', 1) == $num ? 'selected' : '' }}>{{ $day }}</option>
                            @endforeach
                        </select>
                        @error('day_of_week') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="form-group">
                        <label for="start_time" class="form-label">Start Time</label>
                        <input id="start_time" type="time" name="start_time" value="{{ old('start_time', '07:30') }}" required class="form-input">
                        @error('start_time') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="end_time" class="form-label">End Time</label>
                        <input id="end_time" type="time" name="end_time" value="{{ old('end_time', '09:00') }}" required class="form-input">
                        @error('end_time') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="room" class="form-label">Room <span class="text-gray-400 font-normal">(optional)</span></label>
                        <input id="room" type="text" name="room" value="{{ old('room') }}" class="form-input" placeholder="e.g. R-101">
                        @error('room') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="btn-primary">Create Schedule</button>
                    <a href="{{ route('admin.schedules.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
