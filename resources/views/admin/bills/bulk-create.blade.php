<x-layouts.app :title="'Bulk Generate Bills'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Bulk Generate Bills</h1>
                <p class="page-subtitle">Generate tuition or fee bills for multiple students at once</p>
            </div>
            <a href="{{ route('admin.bills.index') }}" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                Back to Bills
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Bulk Form --}}
        <div class="lg:col-span-2">
            <x-card title="Bulk Bill Configuration" subtitle="Choose target students and enter bill details">
                <form id="bulk-bill-form"
                      method="POST"
                      action="{{ route('admin.bills.bulk.store') }}"
                      data-loading
                      data-classroom-counts='@json($classroomCounts)'
                      data-academic-year-counts='@json($academicYearCounts)'
                      data-grade-level-counts='@json($gradeLevelCounts)'
                      data-total-students="{{ $totalStudentsCount }}"
                      class="space-y-6">
                    @csrf

                    {{-- Target Type --}}
                    <div class="form-group">
                        <label for="target_type" class="form-label">Target Audience</label>
                        <select id="target_type" name="target_type" required class="form-select">
                            <option value="classroom" {{ old('target_type', 'classroom') === 'classroom' ? 'selected' : '' }}>
                                Specific Classroom
                            </option>
                            <option value="grade_level" {{ old('target_type') === 'grade_level' ? 'selected' : '' }}>
                                Grade Level (e.g. All Grade 10)
                            </option>
                            <option value="academic_year" {{ old('target_type') === 'academic_year' ? 'selected' : '' }}>
                                Academic Year (All Enrolled Students)
                            </option>
                            <option value="all_students" {{ old('target_type') === 'all_students' ? 'selected' : '' }}>
                                All Students ({{ $totalStudentsCount }} {{ \Illuminate\Support\Str::plural('student', $totalStudentsCount) }})
                            </option>
                        </select>
                        @error('target_type')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Target: Classroom --}}
                    <div id="target-classroom-group" class="form-group">
                        <label for="classroom_id" class="form-label">Classroom</label>
                        <select id="classroom_id" name="classroom_id" class="form-select">
                            <option value="">Select a classroom</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" {{ old('classroom_id') == $classroom->id ? 'selected' : '' }}>
                                    {{ $classroom->name }} — {{ $classroom->academicYear->name }} ({{ $classroom->students_count }} {{ \Illuminate\Support\Str::plural('student', $classroom->students_count) }})
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Target: Grade Level --}}
                    <div id="target-grade-group" class="form-group hidden">
                        <label for="grade_level" class="form-label">Grade Level</label>
                        <select id="grade_level" name="grade_level" class="form-select">
                            <option value="">Select a grade level</option>
                            @foreach ($gradeLevels as $level)
                                <option value="{{ $level }}" {{ old('grade_level') === $level ? 'selected' : '' }}>
                                    Grade {{ $level }}
                                </option>
                            @endforeach
                        </select>
                        @error('grade_level')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Target: Academic Year (required for academic_year, optional scope for grade_level) --}}
                    <div id="target-academic-year-group" class="form-group hidden">
                        <label for="academic_year_id" class="form-label">
                            Academic Year
                            <span id="academic-year-optional-note" class="text-gray-400 font-normal hidden">(optional filter)</span>
                        </label>
                        <select id="academic_year_id" name="academic_year_id" class="form-select">
                            <option value="">All Academic Years</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}"
                                    {{ old('academic_year_id', $activeAcademicYear?->id) == $year->id ? 'selected' : '' }}>
                                    {{ $year->name }}{{ $year->is_active ? ' (Active)' : '' }} ({{ $academicYearCounts[$year->id] ?? 0 }} {{ \Illuminate\Support\Str::plural('student', $academicYearCounts[$year->id] ?? 0) }})
                                </option>
                            @endforeach
                        </select>
                        @error('academic_year_id')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <hr class="border-gray-100">

                    {{-- Title --}}
                    <div class="form-group">
                        <label for="title" class="form-label">Bill Title</label>
                        <input id="title" type="text" name="title" value="{{ old('title') }}" required
                               class="form-input" placeholder="e.g. SPP Februari 2027">
                        @error('title')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Description --}}
                    <div class="form-group">
                        <label for="description" class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                        <textarea id="description" name="description" rows="3"
                                  class="form-input" placeholder="Additional details applied to all generated bills...">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Amount & Due Date --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="form-group">
                            <label for="amount" class="form-label">Amount per Student (Rp)</label>
                            <input id="amount" type="number" name="amount" value="{{ old('amount') }}" required
                                   class="form-input" placeholder="750000" min="0" step="0.01">
                            @error('amount')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="due_date" class="form-label">Due Date</label>
                            <input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}" required
                                   class="form-input">
                            @error('due_date')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Status --}}
                    <div class="form-group">
                        <label for="status" class="form-label">Initial Status</label>
                        <select id="status" name="status" class="form-select">
                            @foreach (App\Enums\BillStatus::cases() as $status)
                                <option value="{{ $status->value }}" {{ old('status', 'unpaid') === $status->value ? 'selected' : '' }}>
                                    {{ $status->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Duplicate Prevention --}}
                    <div class="form-group">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="skip_duplicates" value="1"
                                   {{ old('_token') ? (old('skip_duplicates') ? 'checked' : '') : 'checked' }}
                                   class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <span class="text-sm font-medium text-gray-700">Skip students who already have a bill with the same title</span>
                        </label>
                        <p class="text-xs text-gray-400 mt-1">Recommended to prevent accidental duplicate monthly tuition bills.</p>
                    </div>

                    {{-- Submit --}}
                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" class="btn-primary">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" />
                            </svg>
                            Generate Bulk Bills
                        </button>
                        <a href="{{ route('admin.bills.index') }}" class="btn-ghost">Cancel</a>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Live Estimate Panel --}}
        <div class="lg:col-span-1">
            <x-card title="Estimated Summary" subtitle="Live preview before generating">
                <div class="space-y-4">
                    <div class="p-4 rounded-xl bg-surface-50 border border-gray-100">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Targeted Students</p>
                        <p id="bulk-preview-count" class="text-2xl font-bold text-gray-900 mt-1">0</p>
                    </div>

                    <div class="p-4 rounded-xl bg-surface-50 border border-gray-100">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Amount per Student</p>
                        <p id="bulk-preview-unit" class="text-lg font-semibold text-gray-900 mt-1">Rp 0</p>
                    </div>

                    <div class="p-4 rounded-xl bg-primary-50 border border-primary-100">
                        <p class="text-xs font-medium text-primary-700 uppercase tracking-wider">Projected Total</p>
                        <p id="bulk-preview-total" class="text-2xl font-bold text-primary-700 mt-1">Rp 0</p>
                    </div>

                    <p class="text-xs text-gray-400">
                        Actual generated bills may be fewer if duplicate bills are skipped for students who already have a bill with the same title.
                    </p>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>
