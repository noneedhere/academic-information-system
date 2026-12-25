<x-layouts.app :title="'Classrooms'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Classrooms</h1>
                <p class="page-subtitle">Manage classes, homeroom teachers, and student rosters</p>
            </div>
            <a href="{{ route('admin.classrooms.create') }}" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Classroom
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('admin.classrooms.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="form-group">
                <label for="academic_year_id" class="form-label">Academic Year</label>
                <select id="academic_year_id" name="academic_year_id" class="form-select">
                    <option value="">All Academic Years</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" {{ request('academic_year_id') == $year->id ? 'selected' : '' }}>
                            {{ $year->name }}{{ $year->is_active ? ' (Active)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="grade_level" class="form-label">Grade Level</label>
                <select id="grade_level" name="grade_level" class="form-select">
                    <option value="">All Grades</option>
                    @foreach ($gradeLevels as $level)
                        <option value="{{ $level }}" {{ request('grade_level') === $level ? 'selected' : '' }}>
                            Grade {{ $level }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}"
                       class="form-input" placeholder="Class name or homeroom teacher...">
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    Filter
                </button>
                @if (request()->hasAny(['academic_year_id', 'grade_level', 'search']))
                    <a href="{{ route('admin.classrooms.index') }}" class="btn-ghost">Clear</a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Table --}}
    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Classroom</th>
                        <th>Grade</th>
                        <th>Academic Year</th>
                        <th>Homeroom Teacher</th>
                        <th>Students</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classrooms as $classroom)
                        <tr>
                            <td>
                                <a href="{{ route('admin.classrooms.show', $classroom) }}"
                                   class="font-semibold text-gray-900 hover:text-primary-600 transition-colors">
                                    {{ $classroom->name }}
                                </a>
                                @if ($classroom->description)
                                    <p class="text-xs text-gray-400 mt-0.5 max-w-xs truncate">{{ $classroom->description }}</p>
                                @endif
                            </td>
                            <td>
                                <span class="badge-sky">Grade {{ $classroom->grade_level }}</span>
                            </td>
                            <td>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-sm text-gray-700">{{ $classroom->academicYear->name }}</span>
                                    @if ($classroom->academicYear->is_active)
                                        <span class="badge-emerald">Active</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($classroom->homeroomTeacher)
                                    <div class="flex items-center gap-2">
                                        <img src="{{ $classroom->homeroomTeacher->profile_photo_url }}"
                                             alt="{{ $classroom->homeroomTeacher->name }}"
                                             class="w-7 h-7 rounded-full object-cover">
                                        <span class="text-sm text-gray-700">{{ $classroom->homeroomTeacher->name }}</span>
                                    </div>
                                @else
                                    <span class="text-sm text-gray-400">Unassigned</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-primary">
                                    {{ $classroom->students_count }} {{ \Illuminate\Support\Str::plural('student', $classroom->students_count) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.classrooms.show', $classroom) }}" class="btn-ghost btn-sm whitespace-nowrap text-primary-600 hover:bg-primary-50" title="Manage Students">
                                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                        </svg>
                                        Students
                                    </a>

                                    <a href="{{ route('admin.classrooms.edit', $classroom) }}" class="btn-ghost btn-sm whitespace-nowrap" title="Edit">
                                        <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                        </svg>
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('admin.classrooms.destroy', $classroom) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn-ghost btn-sm whitespace-nowrap text-red-600 hover:text-red-700 hover:bg-red-50"
                                                data-confirm="Are you sure you want to delete classroom {{ $classroom->name }}?">
                                            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12">
                                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                                </svg>
                                <p class="text-gray-500 font-medium">No classrooms found</p>
                                <p class="text-sm text-gray-400 mt-1">Try adjusting your filters or create a new classroom.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Pagination --}}
    @if ($classrooms->hasPages())
        <div class="pagination-wrapper mt-6">
            {{ $classrooms->links() }}
        </div>
    @endif
</x-layouts.app>
