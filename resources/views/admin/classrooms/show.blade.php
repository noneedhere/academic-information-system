<x-layouts.app :title="$classroom->name">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="page-title">{{ $classroom->name }}</h1>
                    <span class="badge-sky">Grade {{ $classroom->grade_level }}</span>
                    @if ($classroom->academicYear->is_active)
                        <span class="badge-emerald">{{ $classroom->academicYear->name }} (Active)</span>
                    @else
                        <span class="badge-primary">{{ $classroom->academicYear->name }}</span>
                    @endif
                </div>
                <p class="page-subtitle">
                    Homeroom Teacher: {{ $classroom->homeroomTeacher?->name ?? 'Unassigned' }}
                    @if ($classroom->description)
                        · {{ $classroom->description }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.classrooms.edit', $classroom) }}" class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                    </svg>
                    Edit Classroom
                </a>
                <a href="{{ route('admin.classrooms.index') }}" class="btn-ghost">
                    Back
                </a>
            </div>
        </div>
    </div>

    {{-- Student Roster Assignment --}}
    <x-card title="Student Roster" subtitle="Check or uncheck students to assign them to {{ $classroom->name }}">
        @error('student_ids')
            <div class="alert-error mb-4">{{ $message }}</div>
        @enderror

        @if ($allStudents->isEmpty())
            <div class="text-center py-10">
                <p class="text-gray-500 font-medium">No students available</p>
                <p class="text-sm text-gray-400 mt-1">Create student accounts in User Management first.</p>
            </div>
        @else
            <form method="POST" action="{{ route('admin.classrooms.students.sync', $classroom) }}" data-loading>
                @csrf
                @method('PUT')

                <div class="overflow-x-auto -mx-5">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="w-12">Enroll</th>
                                <th>Student</th>
                                <th>Email</th>
                                <th>Current Classroom</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($allStudents as $student)
                                @php
                                    $isChecked = in_array($student->id, old('student_ids', $enrolledStudentIds));
                                @endphp
                                <tr>
                                    <td>
                                        <input type="checkbox"
                                               name="student_ids[]"
                                               value="{{ $student->id }}"
                                               id="student_{{ $student->id }}"
                                               {{ $isChecked ? 'checked' : '' }}
                                               class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                                    </td>
                                    <td>
                                        <label for="student_{{ $student->id }}" class="flex items-center gap-3 cursor-pointer">
                                            <img src="{{ $student->profile_photo_url }}" alt="{{ $student->name }}"
                                                 class="w-8 h-8 rounded-full object-cover">
                                            <div>
                                                <p class="font-medium text-gray-900">{{ $student->name }}</p>
                                                <p class="text-xs text-gray-400">{{ '@' . $student->username }}</p>
                                            </div>
                                        </label>
                                    </td>
                                    <td class="text-sm text-gray-600">{{ $student->email }}</td>
                                    <td>
                                        @if ($student->classroom_id === $classroom->id)
                                            <span class="badge-emerald">Enrolled here</span>
                                        @elseif ($student->classroom)
                                            <span class="badge-amber">{{ $student->classroom->name }}</span>
                                        @else
                                            <span class="text-sm text-gray-400">Unassigned</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center gap-3 pt-5 mt-2 border-t border-gray-100">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        Save Student Roster
                    </button>
                    <span class="text-xs text-gray-400">Selecting a student currently in another classroom will move them here.</span>
                </div>
            </form>
        @endif
    </x-card>
</x-layouts.app>
