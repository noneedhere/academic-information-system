<x-layouts.app :title="'Add Recurring SPP Template'">
    <div class="page-header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">New Recurring SPP Template</h1>
                <p class="page-subtitle">Define an automatic monthly tuition generation rule</p>
            </div>
            <a href="{{ route('admin.recurring-bills.index') }}" class="btn-secondary">Back</a>
        </div>
    </div>

    <div class="max-w-3xl">
        <x-card title="Recurring Rule">
            <form method="POST" action="{{ route('admin.recurring-bills.store') }}" data-loading class="space-y-5">
                @csrf

                <div class="form-group">
                    <label for="title_pattern" class="form-label">Title Pattern</label>
                    <input id="title_pattern" type="text" name="title_pattern" value="{{ old('title_pattern', 'SPP {month} {year}') }}" required class="form-input">
                    <p class="text-xs text-gray-400 mt-1">Placeholders supported: <code>{month}</code> and <code>{year}</code>.</p>
                    @error('title_pattern') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="target_type" class="form-label">Target Audience</label>
                        <select id="target_type" name="target_type" required class="form-select">
                            <option value="all_students" {{ old('target_type', 'all_students') === 'all_students' ? 'selected' : '' }}>All Students</option>
                            <option value="academic_year" {{ old('target_type') === 'academic_year' ? 'selected' : '' }}>Academic Year</option>
                            <option value="grade_level" {{ old('target_type') === 'grade_level' ? 'selected' : '' }}>Grade Level</option>
                            <option value="classroom" {{ old('target_type') === 'classroom' ? 'selected' : '' }}>Specific Classroom</option>
                        </select>
                        @error('target_type') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="amount" class="form-label">Amount per Student (Rp)</label>
                        <input id="amount" type="number" name="amount" value="{{ old('amount', 750000) }}" min="0" step="0.01" required class="form-input">
                        @error('amount') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="form-group">
                        <label for="classroom_id" class="form-label">Classroom <span class="text-gray-400 font-normal">(if Classroom)</span></label>
                        <select id="classroom_id" name="classroom_id" class="form-select">
                            <option value="">None</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" {{ old('classroom_id') == $classroom->id ? 'selected' : '' }}>
                                    {{ $classroom->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="grade_level" class="form-label">Grade <span class="text-gray-400 font-normal">(if Grade)</span></label>
                        <select id="grade_level" name="grade_level" class="form-select">
                            <option value="">None</option>
                            @foreach ($gradeLevels as $level)
                                <option value="{{ $level }}" {{ old('grade_level') === $level ? 'selected' : '' }}>Grade {{ $level }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="academic_year_id" class="form-label">Academic Year</label>
                        <select id="academic_year_id" name="academic_year_id" class="form-select">
                            <option value="">None / All</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}" {{ old('academic_year_id', $year->is_active ? $year->id : '') == $year->id ? 'selected' : '' }}>
                                    {{ $year->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="day_of_month" class="form-label">Generate on Day of Month (1–28)</label>
                        <input id="day_of_month" type="number" name="day_of_month" value="{{ old('day_of_month', 1) }}" min="1" max="28" required class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="due_days_after" class="form-label">Due Days After Generation</label>
                        <input id="due_days_after" type="number" name="due_days_after" value="{{ old('due_days_after', 10) }}" min="1" max="60" required class="form-input">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea id="description" name="description" rows="2" class="form-input">{{ old('description', 'Automatic monthly tuition bill.') }}</textarea>
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">Create Template</button>
                    <a href="{{ route('admin.recurring-bills.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
