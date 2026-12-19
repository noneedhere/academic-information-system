<x-layouts.app :title="'Edit Classroom'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Edit Classroom</h1>
                <p class="page-subtitle">Update details for {{ $classroom->name }}</p>
            </div>
            <a href="{{ route('admin.classrooms.index') }}" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                Back to Classrooms
            </a>
        </div>
    </div>

    <div class="max-w-3xl">
        <x-card title="Classroom Information" subtitle="Update the classroom details">
            <form method="POST" action="{{ route('admin.classrooms.update', $classroom) }}" data-loading class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Academic Year --}}
                <div class="form-group">
                    <label for="academic_year_id" class="form-label">Academic Year</label>
                    <select id="academic_year_id" name="academic_year_id" required class="form-select">
                        <option value="">Select an academic year</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}"
                                {{ old('academic_year_id', $classroom->academic_year_id) == $year->id ? 'selected' : '' }}>
                                {{ $year->name }}{{ $year->is_active ? ' (Active)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('academic_year_id')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Name & Grade Level --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="name" class="form-label">Classroom Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $classroom->name) }}" required
                               class="form-input" placeholder="e.g. X IPA 1">
                        @error('name')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="grade_level" class="form-label">Grade Level</label>
                        <input id="grade_level" type="text" name="grade_level" value="{{ old('grade_level', $classroom->grade_level) }}" required
                               class="form-input" placeholder="e.g. 10, 11, 12">
                        @error('grade_level')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Homeroom Teacher --}}
                <div class="form-group">
                    <label for="homeroom_teacher_id" class="form-label">Homeroom Teacher <span class="text-gray-400 font-normal">(optional)</span></label>
                    <select id="homeroom_teacher_id" name="homeroom_teacher_id" class="form-select">
                        <option value="">Unassigned</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}"
                                {{ old('homeroom_teacher_id', $classroom->homeroom_teacher_id) == $teacher->id ? 'selected' : '' }}>
                                {{ $teacher->name }} ({{ $teacher->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('homeroom_teacher_id')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="form-group">
                    <label for="description" class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea id="description" name="description" rows="3"
                              class="form-input" placeholder="Optional notes about this classroom...">{{ old('description', $classroom->description) }}</textarea>
                    @error('description')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Submit --}}
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        Update Classroom
                    </button>
                    <a href="{{ route('admin.classrooms.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
