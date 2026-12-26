<x-layouts.app :title="'Assignments'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Digital Assignments</h1>
                <p class="page-subtitle">Create homework, collect digital submissions, and grade student work</p>
            </div>
            @can('create', App\Models\Assignment::class)
                <a href="{{ route('assignments.create') }}" class="btn-primary">Create Assignment</a>
            @endcan
        </div>
    </div>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('assignments.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="form-group">
                <label for="classroom_id" class="form-label">Classroom</label>
                <select id="classroom_id" name="classroom_id" class="form-select">
                    <option value="">All Classrooms</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" {{ request('classroom_id') == $classroom->id ? 'selected' : '' }}>{{ $classroom->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="subject_id" class="form-label">Subject</label>
                <select id="subject_id" name="subject_id" class="form-select">
                    <option value="">All Subjects</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ request('subject_id') == $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if (request()->hasAny(['classroom_id', 'subject_id']))
                    <a href="{{ route('assignments.index') }}" class="btn-ghost">Clear</a>
                @endif
            </div>
        </form>
    </x-card>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Classroom & Subject</th>
                        <th>Due Date</th>
                        <th>Submissions</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td>
                                <a href="{{ route('assignments.show', $assignment) }}" class="font-semibold text-gray-900 hover:text-primary-600">
                                    {{ $assignment->title }}
                                </a>
                                <p class="text-xs text-gray-400">Max Score: {{ $assignment->max_score }}</p>
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="badge-sky">{{ $assignment->classroom?->name }}</span>
                                    <span class="badge-primary">{{ $assignment->subject?->name }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="text-sm text-gray-800">{{ $assignment->due_at->format('d M Y, H:i') }}</p>
                                @if ($assignment->isPastDue())
                                    <span class="badge-red mt-0.5">Closed / Past Due</span>
                                @else
                                    <span class="badge-emerald mt-0.5">Open</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-amber">{{ $assignment->submissions_count }} submitted</span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('assignments.show', $assignment) }}" class="btn-secondary btn-sm">Review & Grade</a>
                                    @can('delete', $assignment)
                                        <form method="POST" action="{{ route('assignments.destroy', $assignment) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-ghost btn-sm text-red-600 hover:bg-red-50"
                                                    data-confirm="Delete assignment {{ $assignment->title }}?">Delete</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-12 text-gray-400">No assignments posted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($assignments->hasPages())
        <div class="pagination-wrapper mt-6">{{ $assignments->links() }}</div>
    @endif
</x-layouts.app>
