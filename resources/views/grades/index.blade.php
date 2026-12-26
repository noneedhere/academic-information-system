<x-layouts.app :title="'Gradebook'">
    <div class="page-header">
        <h1 class="page-title">Gradebook</h1>
        <p class="page-subtitle">Record Assignment (30%), Midterm (30%), and Final Exam (40%) scores per classroom</p>
    </div>

    {{-- Selector --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('grades.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="form-group">
                <label for="classroom_id" class="form-label">Classroom</label>
                <select id="classroom_id" name="classroom_id" class="form-select">
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" {{ $selectedClassroom?->id == $classroom->id ? 'selected' : '' }}>
                            {{ $classroom->name }} ({{ $classroom->academicYear->name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="subject_id" class="form-label">Subject</label>
                <select id="subject_id" name="subject_id" class="form-select">
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ $selectedSubject?->id == $subject->id ? 'selected' : '' }}>
                            {{ $subject->code }} — {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="semester" class="form-label">Semester</label>
                <select id="semester" name="semester" class="form-select">
                    <option value="1" {{ $selectedSemester === 1 ? 'selected' : '' }}>Semester 1 (Odd)</option>
                    <option value="2" {{ $selectedSemester === 2 ? 'selected' : '' }}>Semester 2 (Even)</option>
                </select>
            </div>
            <div class="form-group flex items-end">
                <button type="submit" class="btn-secondary w-full">Load Gradebook</button>
            </div>
        </form>
    </x-card>

    @if (!$selectedClassroom || !$selectedSubject)
        <x-card>
            <div class="text-center py-10 text-gray-400">
                Please configure classrooms and subjects first before entering grades.
            </div>
        </x-card>
    @elseif ($students->isEmpty())
        <x-card>
            <div class="text-center py-10 text-gray-400">
                No students are currently enrolled in {{ $selectedClassroom->name }}.
            </div>
        </x-card>
    @else
        <form method="POST" action="{{ route('grades.store') }}" data-loading>
            @csrf
            <input type="hidden" name="classroom_id" value="{{ $selectedClassroom->id }}">
            <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">
            <input type="hidden" name="semester" value="{{ $selectedSemester }}">

            <x-card title="{{ $selectedSubject->name }} — {{ $selectedClassroom->name }} (Semester {{ $selectedSemester }})"
                    subtitle="Final Grade = 30% Assignment + 30% Midterm + 40% Final Exam"
                    :padding="false">
                @if (!empty($lmsAssignmentAverages))
                    <div class="px-5 py-3 bg-primary-50/70 border-b border-primary-100 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-primary-900">
                            <strong>LMS Sync Available:</strong> {{ count($lmsAssignmentAverages) }} student(s) have graded digital assignments for {{ $selectedSubject->name }}.
                        </p>
                        <button type="button" id="fill-lms-scores-btn" class="btn-secondary btn-sm">
                            Auto-Fill Assignment Scores from LMS
                        </button>
                    </div>
                @endif
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th class="w-28">Assignment</th>
                                <th class="w-28">Midterm</th>
                                <th class="w-28">Final Exam</th>
                                <th class="w-24 text-center">Final</th>
                                <th>Notes</th>
                                <th class="text-right">Report</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $idx => $student)
                                @php
                                    $grade = $existingGrades->get($student->id);
                                    $lmsAvg = $lmsAssignmentAverages[$student->id] ?? null;
                                @endphp
                                <tr>
                                    <td>
                                        <input type="hidden" name="grades[{{ $idx }}][student_id]" value="{{ $student->id }}">
                                        <p class="font-medium text-gray-900">{{ $student->name }}</p>
                                        <p class="text-xs text-gray-400">{{ '@' . $student->username }}</p>
                                    </td>
                                    <td>
                                        <input type="number" name="grades[{{ $idx }}][assignment_score]"
                                               value="{{ old("grades.{$idx}.assignment_score", $grade?->assignment_score ?? 0) }}"
                                               data-lms-avg="{{ $lmsAvg !== null ? number_format($lmsAvg, 2, '.', '') : '' }}"
                                               min="0" max="100" step="0.01" required class="form-input text-sm py-1.5 px-2.5">
                                        @if ($lmsAvg !== null)
                                            <p class="text-[11px] text-primary-700 mt-1 whitespace-nowrap">
                                                LMS Avg: <strong>{{ number_format($lmsAvg, 1) }}</strong>
                                            </p>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="number" name="grades[{{ $idx }}][midterm_score]"
                                               value="{{ old("grades.{$idx}.midterm_score", $grade?->midterm_score ?? 0) }}"
                                               min="0" max="100" step="0.01" required class="form-input text-sm py-1.5 px-2.5">
                                    </td>
                                    <td>
                                        <input type="number" name="grades[{{ $idx }}][final_score]"
                                               value="{{ old("grades.{$idx}.final_score", $grade?->final_score ?? 0) }}"
                                               min="0" max="100" step="0.01" required class="form-input text-sm py-1.5 px-2.5">
                                    </td>
                                    <td class="text-center whitespace-nowrap">
                                        @if ($grade)
                                            <span class="badge-{{ $grade->letterColor() }}">
                                                {{ number_format((float) $grade->final_grade, 1) }} ({{ $grade->letter_grade }})
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="text" name="grades[{{ $idx }}][notes]"
                                               value="{{ old("grades.{$idx}.notes", $grade?->notes) }}"
                                               class="form-input text-sm py-1.5 px-2.5" placeholder="Optional feedback...">
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="{{ route('report-card.download', ['student' => $student->id, 'semester' => $selectedSemester]) }}"
                                           class="btn-ghost btn-sm text-primary-600">
                                            PDF
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <div class="mt-6">
                <button type="submit" class="btn-primary">Save All Grades</button>
            </div>
        </form>

        @if (!empty($lmsAssignmentAverages))
            <script>
                document.getElementById('fill-lms-scores-btn')?.addEventListener('click', function () {
                    let filled = 0;
                    document.querySelectorAll('input[data-lms-avg]').forEach(function (input) {
                        const avg = input.getAttribute('data-lms-avg');
                        if (avg !== null && avg !== '') {
                            input.value = avg;
                            input.classList.add('ring-2', 'ring-primary-400');
                            setTimeout(function () {
                                input.classList.remove('ring-2', 'ring-primary-400');
                            }, 1200);
                            filled++;
                        }
                    });
                    if (filled > 0) {
                        this.textContent = `Filled ${filled} Score(s) — Click Save All Grades`;
                    }
                });
            </script>
        @endif
    @endif
</x-layouts.app>
