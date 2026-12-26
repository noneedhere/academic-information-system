<x-layouts.app :title="$student->name . ' — Grades & Schedule'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">{{ $student->name }} — Grades & Schedule</h1>
                <p class="page-subtitle">{{ $student->classroom?->name ?? 'Unassigned' }} · Semester {{ $semester }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('parent.children.grades', ['student' => $student->id, 'semester' => 1]) }}"
                   class="{{ $semester === 1 ? 'btn-primary' : 'btn-secondary' }} btn-sm">Semester 1</a>
                <a href="{{ route('parent.children.grades', ['student' => $student->id, 'semester' => 2]) }}"
                   class="{{ $semester === 2 ? 'btn-primary' : 'btn-secondary' }} btn-sm">Semester 2</a>
                <a href="{{ route('report-card.download', ['student' => $student->id, 'semester' => $semester]) }}"
                   class="btn-secondary btn-sm">Download Report Card PDF</a>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <x-card title="Academic Transcript — Semester {{ $semester }} (Average: {{ number_format($averageScore, 2) }} / {{ $averageLetter }})" :padding="false">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th class="text-center">Assign.</th>
                            <th class="text-center">Midterm</th>
                            <th class="text-center">Final</th>
                            <th class="text-center">Score</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($grades as $grade)
                            <tr>
                                <td class="font-medium text-gray-900">{{ $grade->subject?->name }}</td>
                                <td class="text-center">{{ number_format((float) $grade->assignment_score, 1) }}</td>
                                <td class="text-center">{{ number_format((float) $grade->midterm_score, 1) }}</td>
                                <td class="text-center">{{ number_format((float) $grade->final_score, 1) }}</td>
                                <td class="text-center"><span class="badge-{{ $grade->letterColor() }}">{{ number_format((float) $grade->final_grade, 1) }} ({{ $grade->letter_grade }})</span></td>
                                <td class="text-sm text-gray-500">{{ $grade->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-10 text-gray-400">No grades recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card title="Weekly Class Schedule" :padding="false">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Subject</th>
                            <th>Teacher</th>
                            <th>Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($schedules->flatten() as $item)
                            <tr>
                                <td class="font-medium text-gray-900">{{ $item->dayName() }}</td>
                                <td class="font-mono text-xs">{{ substr($item->start_time, 0, 5) }} – {{ substr($item->end_time, 0, 5) }}</td>
                                <td class="font-medium text-gray-900">{{ $item->subject?->name }}</td>
                                <td class="text-sm text-gray-600">{{ $item->teacher?->name }}</td>
                                <td class="text-sm text-gray-500">{{ $item->room ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-10 text-gray-400">No class schedule entries yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
