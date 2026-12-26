<x-layouts.app :title="'Live QR Attendance'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Live QR Attendance</h1>
                <p class="page-subtitle">Open a dynamic rotating QR session with automatic Late detection</p>
            </div>
            <a href="{{ route('attendance.index') }}" class="btn-secondary">
                Back to Attendance
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Start New Session Form --}}
        <div class="lg:col-span-1">
            <x-card title="Start QR Session" subtitle="QR code rotates automatically every 30 seconds">
                <form method="POST" action="{{ route('attendance.qr.store') }}" data-loading class="space-y-4">
                    @csrf

                    <div class="form-group">
                        <label for="classroom_id" class="form-label">Classroom <span class="text-gray-400 font-normal">(optional)</span></label>
                        <select id="classroom_id" name="classroom_id" class="form-select">
                            <option value="">All Students</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" {{ old('classroom_id') == $classroom->id ? 'selected' : '' }}>
                                    {{ $classroom->name }} ({{ $classroom->academicYear->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="date" class="form-label">Attendance Date</label>
                        <input id="date" type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required class="form-input">
                        @error('date')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="form-group">
                            <label for="late_after" class="form-label">Late After</label>
                            <input id="late_after" type="time" name="late_after"
                                   value="{{ old('late_after', now()->addMinutes(15)->format('H:i')) }}" required class="form-input">
                            @error('late_after')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="duration_minutes" class="form-label">Duration (min)</label>
                            <input id="duration_minutes" type="number" name="duration_minutes"
                                   value="{{ old('duration_minutes', 60) }}" min="5" max="240" required class="form-input">
                            @error('duration_minutes')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn-primary w-full">
                        Start Live QR Session
                    </button>
                </form>
            </x-card>
        </div>

        {{-- Recent Sessions --}}
        <div class="lg:col-span-2">
            <x-card title="Your QR Sessions" subtitle="Click Open Live Screen to project the dynamic QR code" :padding="false">
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Classroom</th>
                                <th>Late Cutoff</th>
                                <th>Status</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sessions as $session)
                                <tr>
                                    <td class="font-medium text-gray-900">{{ $session->date->format('d M Y') }}</td>
                                    <td>
                                        <span class="badge-sky">{{ $session->classroom?->name ?? 'All Students' }}</span>
                                    </td>
                                    <td class="font-mono text-xs text-gray-600">{{ substr($session->late_after, 0, 5) }}</td>
                                    <td>
                                        @if ($session->isOpen())
                                            <span class="badge-emerald">Live</span>
                                        @else
                                            <span class="badge bg-gray-100 text-gray-600 ring-1 ring-gray-300/60">Closed</span>
                                        @endif
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <a href="{{ route('attendance.qr.show', $session) }}" class="btn-secondary btn-sm">
                                            {{ $session->isOpen() ? 'Open Live Screen' : 'View Summary' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-12 text-gray-400">
                                        No QR sessions started yet. Start one on the left!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            @if ($sessions->hasPages())
                <div class="pagination-wrapper mt-4">
                    {{ $sessions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
