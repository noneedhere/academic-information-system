<x-layouts.app :title="'Create Assignment'">
    <div class="page-header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Create Digital Assignment</h1>
                <p class="page-subtitle">Students in the target classroom will be notified automatically</p>
            </div>
            <a href="{{ route('assignments.index') }}" class="btn-secondary">Back</a>
        </div>
    </div>

    <div class="max-w-3xl">
        <x-card title="Assignment Details">
            <form method="POST" action="{{ route('assignments.store') }}" enctype="multipart/form-data" data-loading class="space-y-5">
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

                <div class="form-group">
                    <label for="title" class="form-label">Assignment Title</label>
                    <input id="title" type="text" name="title" value="{{ old('title') }}" required class="form-input" placeholder="e.g. Calculus Problem Set #2">
                    @error('title') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="instructions" class="form-label">Instructions</label>
                    <textarea id="instructions" name="instructions" rows="5" required class="form-input" placeholder="Describe the task, deliverables, and grading rubric...">{{ old('instructions') }}</textarea>
                    @error('instructions') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="due_at" class="form-label">Due Date & Time</label>
                        <input id="due_at" type="datetime-local" name="due_at"
                               value="{{ old('due_at', now()->addDays(7)->format('Y-m-d\T23:59')) }}" required class="form-input">
                        @error('due_at') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="max_score" class="form-label">Maximum Score</label>
                        <input id="max_score" type="number" name="max_score" value="{{ old('max_score', 100) }}" min="1" max="1000" required class="form-input">
                        @error('max_score') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="attachment" class="form-label">Worksheet / Attachment <span class="text-gray-400 font-normal">(optional, max 5 MB)</span></label>
                    <input id="attachment" type="file" name="attachment" class="form-input file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700">
                    @error('attachment') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">Publish Assignment</button>
                    <a href="{{ route('assignments.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
