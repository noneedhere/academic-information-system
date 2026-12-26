<x-layouts.app :title="'My Assignments'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">My Assignments</h1>
                <p class="page-subtitle">{{ $student->classroom?->name ?? 'Unassigned' }} · Submit tasks online and view teacher feedback</p>
            </div>
            <form method="GET" action="{{ route('student.assignments.index') }}" class="flex items-center gap-2">
                <select name="subject_id" class="form-select text-sm">
                    <option value="">All Subjects</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ request('subject_id') == $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary btn-sm">Filter</button>
            </form>
        </div>
    </div>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Subject & Teacher</th>
                        <th>Due Date</th>
                        <th>Status & Score</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        @php
                            $sub = $assignment->submissions->first();
                        @endphp
                        <tr>
                            <td class="font-semibold text-gray-900">{{ $assignment->title }}</td>
                            <td>
                                <span class="badge-primary">{{ $assignment->subject?->name }}</span>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $assignment->teacher?->name }}</p>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="text-sm text-gray-800">{{ $assignment->due_at->format('d M Y, H:i') }}</p>
                                @if (!$sub && $assignment->isPastDue())
                                    <span class="badge-red mt-0.5">Overdue</span>
                                @endif
                            </td>
                            <td>
                                @if ($sub && $sub->isGraded())
                                    <span class="badge-emerald">Graded: {{ $sub->score }} / {{ $assignment->max_score }}</span>
                                @elseif ($sub)
                                    <span class="badge-{{ $sub->is_late ? 'orange' : 'sky' }}">
                                        {{ $sub->is_late ? 'Submitted Late' : 'Submitted' }}
                                    </span>
                                @else
                                    <span class="badge-amber">Pending</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('student.assignments.show', $assignment) }}" class="btn-primary btn-sm">
                                    {{ $sub ? 'View / Update' : 'Open & Submit' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-12 text-gray-400">No assignments for your classroom yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($assignments->hasPages())
        <div class="pagination-wrapper mt-6">{{ $assignments->links() }}</div>
    @endif
</x-layouts.app>
