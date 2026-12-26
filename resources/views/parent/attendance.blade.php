<x-layouts.app :title="$student->name . ' — Attendance'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">{{ $student->name }} — Attendance</h1>
                <p class="page-subtitle">{{ $student->classroom?->name ?? 'Unassigned' }} · Parent Portal (Read-Only)</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('parent.children.bills', $student) }}" class="btn-secondary btn-sm">Bills</a>
                <a href="{{ route('parent.children.grades', $student) }}" class="btn-secondary btn-sm">Grades & Schedule</a>
                <a href="{{ route('dashboard') }}" class="btn-ghost btn-sm">Dashboard</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="stat-card"><div><p class="text-sm text-gray-500">Total Records</p><p class="text-2xl font-bold text-gray-900">{{ $totalRecords }}</p></div></div>
        <div class="stat-card"><div><p class="text-sm text-gray-500">Present Days</p><p class="text-2xl font-bold text-emerald-600">{{ $presentCount }}</p></div></div>
        <div class="stat-card"><div><p class="text-sm text-gray-500">Attendance Rate</p><p class="text-2xl font-bold {{ $attendancePercentage >= 75 ? 'text-emerald-600' : 'text-red-600' }}">{{ $attendancePercentage }}%</p></div></div>
    </div>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Teacher</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attendances as $attendance)
                        <tr>
                            <td class="font-medium text-gray-900">{{ $attendance->date->format('d M Y') }}</td>
                            <td class="font-mono text-xs">{{ $attendance->time }}</td>
                            <td><span class="badge-{{ $attendance->status->color() }}">{{ $attendance->status->label() }}</span></td>
                            <td class="text-sm text-gray-600">{{ $attendance->teacher?->name ?? '—' }}</td>
                            <td class="text-sm text-gray-500">{{ $attendance->notes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-12 text-gray-400">No attendance records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($attendances->hasPages())
        <div class="pagination-wrapper mt-6">{{ $attendances->links() }}</div>
    @endif
</x-layouts.app>
