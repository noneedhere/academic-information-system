<x-layouts.app :title="'Subject Attendance'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">My Subject Attendance</h1>
                <p class="page-subtitle">Per-subject session attendance history and participation rates</p>
            </div>
            <a href="{{ route('student.attendance.index') }}" class="btn-secondary">Daily Attendance</a>
        </div>
    </div>

    @if ($subjectBreakdown->isNotEmpty())
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            @foreach ($subjectBreakdown as $item)
                <div class="stat-card">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-mono text-gray-400">{{ $item['code'] }}</p>
                        <p class="text-sm font-semibold text-gray-900 truncate">{{ $item['subject'] }}</p>
                        <p class="text-2xl font-bold {{ $item['rate'] >= 75 ? 'text-emerald-600' : 'text-red-600' }} mt-1">
                            {{ $item['rate'] }}%
                        </p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $item['attended'] }}/{{ $item['total'] }} sessions · {{ $item['absent'] }} absent</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <x-card title="Session History" :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Subject</th>
                        <th>Time Slot</th>
                        <th>Teacher</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td class="font-medium text-gray-900 whitespace-nowrap">{{ $record->date->format('d M Y') }}</td>
                            <td>
                                <p class="font-medium text-gray-900">{{ $record->schedule?->subject?->name ?? '—' }}</p>
                                <p class="text-xs font-mono text-gray-400">{{ $record->schedule?->subject?->code }}</p>
                            </td>
                            <td class="font-mono text-xs text-gray-500 whitespace-nowrap">
                                @if ($record->schedule)
                                    {{ substr($record->schedule->start_time, 0, 5) }}–{{ substr($record->schedule->end_time, 0, 5) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-sm text-gray-600">{{ $record->teacher?->name ?? '—' }}</td>
                            <td><span class="badge-{{ $record->status->color() }}">{{ $record->status->label() }}</span></td>
                            <td class="text-sm text-gray-500">{{ $record->notes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-gray-400">No per-subject attendance sessions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($records->hasPages())
        <div class="pagination-wrapper mt-6">{{ $records->links() }}</div>
    @endif
</x-layouts.app>
