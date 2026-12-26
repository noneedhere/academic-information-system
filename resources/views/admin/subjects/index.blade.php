<x-layouts.app :title="'Subjects'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Subjects</h1>
                <p class="page-subtitle">Manage academic subjects and curriculum catalog</p>
            </div>
            <a href="{{ route('admin.subjects.create') }}" class="btn-primary">Add Subject</a>
        </div>
    </div>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('admin.subjects.index') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="search" value="{{ request('search') }}" class="form-input flex-1" placeholder="Search by code or subject name...">
            <button type="submit" class="btn-primary">Search</button>
            @if (request()->filled('search'))
                <a href="{{ route('admin.subjects.index') }}" class="btn-ghost">Clear</a>
            @endif
        </form>
    </x-card>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Subject Name</th>
                        <th>Schedules</th>
                        <th>Grades</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subjects as $subject)
                        <tr>
                            <td><span class="badge-primary font-mono">{{ $subject->code }}</span></td>
                            <td>
                                <p class="font-medium text-gray-900">{{ $subject->name }}</p>
                                @if ($subject->description)
                                    <p class="text-xs text-gray-400 mt-0.5 max-w-md truncate">{{ $subject->description }}</p>
                                @endif
                            </td>
                            <td>{{ $subject->schedules_count }}</td>
                            <td>{{ $subject->grades_count }}</td>
                            <td class="text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.subjects.edit', $subject) }}" class="btn-ghost btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm text-red-600 hover:bg-red-50"
                                                data-confirm="Delete subject {{ $subject->name }}?">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12 text-gray-400">No subjects found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($subjects->hasPages())
        <div class="pagination-wrapper mt-6">{{ $subjects->links() }}</div>
    @endif
</x-layouts.app>
