<x-layouts.app :title="'Schedule'">
    <div class="page-header">
        <h1 class="page-title">{{ $user->isTeacher() ? 'My Teaching Schedule' : 'Class Schedule' }}</h1>
        <p class="page-subtitle">{{ $subtitle }}</p>
    </div>

    @if ($schedules->isEmpty())
        <x-card>
            <div class="text-center py-12 text-gray-400">
                <p class="font-medium text-gray-500">No schedule entries available yet.</p>
            </div>
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach (App\Models\Schedule::DAYS as $dayNum => $dayName)
                @if ($schedules->has($dayNum))
                    <x-card :title="$dayName" :padding="false">
                        <div class="divide-y divide-gray-100">
                            @foreach ($schedules->get($dayNum) as $item)
                                <div class="px-5 py-3.5 flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-gray-900 text-sm">{{ $item->subject?->name }}</p>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            @if ($user->isTeacher())
                                                Class: <span class="font-medium text-gray-700">{{ $item->classroom?->name }}</span>
                                            @else
                                                Teacher: <span class="font-medium text-gray-700">{{ $item->teacher?->name }}</span>
                                            @endif
                                            @if ($item->room)
                                                · Room {{ $item->room }}
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                                        <span class="badge-primary font-mono">
                                            {{ substr($item->start_time, 0, 5) }}–{{ substr($item->end_time, 0, 5) }}
                                        </span>
                                        @if ($user->isTeacher())
                                            <a href="{{ route('subject-attendance.create', $item) }}"
                                               class="text-xs font-semibold text-primary-600 hover:underline whitespace-nowrap">
                                                Take Attendance →
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif
            @endforeach
        </div>
    @endif
</x-layouts.app>
