<x-layouts.app :title="'My Grades & E-Report'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">My Grades & E-Report</h1>
                <p class="page-subtitle">
                    {{ $student->classroom?->name ?? 'Unassigned' }}
                    @if ($academicYear)
                        · Academic Year {{ $academicYear->name }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('student.grades.index', ['semester' => 1]) }}"
                   class="{{ $semester === 1 ? 'btn-primary' : 'btn-secondary' }} btn-sm">Semester 1</a>
                <a href="{{ route('student.grades.index', ['semester' => 2]) }}"
                   class="{{ $semester === 2 ? 'btn-primary' : 'btn-secondary' }} btn-sm">Semester 2</a>
                <a href="{{ route('report-card.download', ['student' => $student->id, 'semester' => $semester]) }}"
                   class="btn-secondary btn-sm">
                    Download Report Card PDF
                </a>
            </div>
        </div>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="stat-card">
            <div>
                <p class="text-sm text-gray-500">Subjects Graded</p>
                <p class="text-2xl font-bold text-gray-900">{{ $grades->count() }}</p>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-gray-500">Semester Average</p>
                <p class="text-2xl font-bold text-primary-600">{{ number_format($averageScore, 2) }}</p>
            </div>
        </div>
        <div class="stat-card">
            <div>
                <p class="text-sm text-gray-500">Overall Predicate</p>
                <p class="text-2xl font-bold text-emerald-600">{{ $averageLetter }}</p>
            </div>
        </div>
    </div>

    {{-- Grades Table --}}
    <x-card title="Semester {{ $semester }} Transcript" :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Teacher</th>
                        <th class="text-center">Assignment (30%)</th>
                        <th class="text-center">Midterm (30%)</th>
                        <th class="text-center">Final (40%)</th>
                        <th class="text-center">Final Grade</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($grades as $grade)
                        <tr>
                            <td>
                                <p class="font-medium text-gray-900">{{ $grade->subject?->name }}</p>
                                <p class="text-xs font-mono text-gray-400">{{ $grade->subject?->code }}</p>
                            </td>
                            <td class="text-sm text-gray-600">{{ $grade->teacher?->name ?? '—' }}</td>
                            <td class="text-center">{{ number_format((float) $grade->assignment_score, 1) }}</td>
                            <td class="text-center">{{ number_format((float) $grade->midterm_score, 1) }}</td>
                            <td class="text-center">{{ number_format((float) $grade->final_score, 1) }}</td>
                            <td class="text-center whitespace-nowrap">
                                <span class="badge-{{ $grade->letterColor() }}">
                                    {{ number_format((float) $grade->final_grade, 1) }} ({{ $grade->letter_grade }})
                                </span>
                            </td>
                            <td class="text-sm text-gray-500">{{ $grade->notes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-gray-400">
                                No grades recorded for Semester {{ $semester }} yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-layouts.app>
