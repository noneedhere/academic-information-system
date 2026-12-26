<x-layouts.app :title="$assignment->title">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="page-title">{{ $assignment->title }}</h1>
                    <span class="badge-sky">{{ $assignment->classroom?->name }}</span>
                    <span class="badge-primary">{{ $assignment->subject?->name }}</span>
                </div>
                <p class="page-subtitle">Due: {{ $assignment->due_at->format('d M Y, H:i') }} · Max Score: {{ $assignment->max_score }}</p>
            </div>
            <a href="{{ route('assignments.index') }}" class="btn-secondary">Back to Assignments</a>
        </div>
    </div>

    <x-card title="Instructions" class="mb-6">
        <p class="text-sm text-gray-700 whitespace-pre-line">{{ $assignment->instructions }}</p>
        @if ($assignment->attachment_url)
            <div class="mt-3">
                <a href="{{ $assignment->attachment_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm">
                    Download Worksheet ↗
                </a>
            </div>
        @endif
    </x-card>

    <x-card title="Student Submissions ({{ $submissionsByStudent->count() }} / {{ $students->count() }})" :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Submission</th>
                        <th>Submitted At</th>
                        <th class="text-right">Score & Feedback</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        @php
                            $sub = $submissionsByStudent->get($student->id);
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap">
                                <p class="font-medium text-gray-900">{{ $student->name }}</p>
                                <p class="text-xs text-gray-400">{{ '@' . $student->username }}</p>
                            </td>
                            <td class="max-w-sm">
                                @if ($sub)
                                    @if ($sub->answer_text)
                                        <p class="text-sm text-gray-700 whitespace-pre-line">{{ $sub->answer_text }}</p>
                                    @endif
                                    @if ($sub->file_url)
                                        <a href="{{ $sub->file_url }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-block text-xs font-semibold text-primary-600 hover:underline mt-1">
                                            Download Student File ↗
                                        </a>
                                    @endif
                                @else
                                    <span class="badge bg-gray-100 text-gray-500">Not Submitted</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($sub)
                                    <p class="text-xs text-gray-600">{{ $sub->submitted_at->format('d M Y, H:i') }}</p>
                                    @if ($sub->is_late)
                                        <span class="badge-orange mt-0.5">Late</span>
                                    @else
                                        <span class="badge-emerald mt-0.5">On Time</span>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($sub)
                                    <form method="POST" action="{{ route('assignments.submissions.grade', $sub) }}" class="inline-flex flex-col items-end gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" name="score" value="{{ $sub->score }}"
                                                   min="0" max="{{ $assignment->max_score }}" step="0.01" required
                                                   placeholder="0-{{ $assignment->max_score }}"
                                                   class="form-input text-xs py-1.5 px-2 w-24">
                                            <input type="text" name="feedback" value="{{ $sub->feedback }}"
                                                   placeholder="Feedback..."
                                                   class="form-input text-xs py-1.5 px-2.5 w-40">
                                            <button type="submit" class="btn-primary btn-sm">Save</button>
                                        </div>
                                        @if ($sub->isGraded())
                                            <span class="text-[11px] text-emerald-600 font-medium">Graded: {{ $sub->score }}/{{ $assignment->max_score }}</span>
                                        @endif
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">Waiting</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-10 text-gray-400">No students enrolled in this classroom.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</x-layouts.app>
