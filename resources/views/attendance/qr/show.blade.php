<x-layouts.app :title="'Live QR Session'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="page-title">Live QR Check-In</h1>
                    <span class="badge-sky">{{ $session->classroom?->name ?? 'All Students' }}</span>
                    @if ($session->isOpen())
                        <span id="qr-status-badge" class="badge-emerald">Live</span>
                    @else
                        <span id="qr-status-badge" class="badge bg-gray-100 text-gray-600 ring-1 ring-gray-300/60">Closed</span>
                    @endif
                </div>
                <p class="page-subtitle">
                    Date: {{ $session->date->format('d M Y') }} · Late after {{ substr($session->late_after, 0, 5) }} · Expires {{ $session->expires_at->format('H:i') }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if ($session->isOpen())
                    <form method="POST" action="{{ route('attendance.qr.close', $session) }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-danger btn-sm" data-confirm="Close this QR attendance session?">
                            Close Session
                        </button>
                    </form>
                @endif
                <a href="{{ route('attendance.qr.index') }}" class="btn-secondary btn-sm">All Sessions</a>
            </div>
        </div>
    </div>

    <div id="live-qr-container"
         data-live-url="{{ route('attendance.qr.live', $session) }}"
         data-checkin-url="{{ $checkinUrl }}"
         data-is-open="{{ $session->isOpen() ? '1' : '0' }}"
         class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Dynamic QR Display --}}
        <div class="lg:col-span-1">
            <x-card title="Dynamic QR Code" subtitle="Rotates automatically every 30 seconds">
                @if ($session->isOpen())
                    <div class="flex flex-col items-center text-center">
                        <div class="p-4 bg-white rounded-2xl border-2 border-primary-100 shadow-sm">
                            <canvas id="qr-canvas" class="w-56 h-56"></canvas>
                        </div>

                        <div class="mt-4 w-full p-3 rounded-xl bg-surface-50 border border-gray-100">
                            <p class="text-[11px] uppercase tracking-wider text-gray-400 font-semibold">Manual Check-In Code</p>
                            <p id="qr-token-text" class="text-2xl font-mono font-bold tracking-[0.2em] text-primary-700 mt-1">{{ $token }}</p>
                            <p class="text-xs text-gray-500 mt-1">
                                Rotates in <span id="qr-countdown" class="font-mono font-semibold text-gray-900">{{ $session->secondsUntilRotation() }}</span>s
                            </p>
                        </div>

                        <p class="text-xs text-gray-400 mt-3">
                            Students can scan the QR code or open <strong>QR Check-In</strong> in their SIAKAD sidebar and enter the code above.
                        </p>
                    </div>
                @else
                    <div class="text-center py-10 text-gray-400">
                        <p class="font-medium text-gray-600">This session is closed.</p>
                        <p class="text-xs mt-1">No further QR check-ins are accepted.</p>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Real-Time Check-In Feed --}}
        <div class="lg:col-span-2">
            <x-card title="Live Check-Ins" subtitle="Updates automatically every 3 seconds" :padding="false">
                <x-slot:headerActions>
                    <span class="badge-primary">
                        <span id="qr-checkin-count">{{ $checkedIn->count() }}</span> Checked In
                    </span>
                </x-slot:headerActions>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Classroom</th>
                                <th>Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="qr-checkin-tbody">
                            @forelse ($checkedIn as $record)
                                <tr>
                                    <td class="font-medium text-gray-900">{{ $record->student?->name ?? '—' }}</td>
                                    <td><span class="badge-sky">{{ $record->student?->classroom?->name ?? 'Unassigned' }}</span></td>
                                    <td class="font-mono text-xs">{{ $record->time }}</td>
                                    <td><span class="badge-{{ $record->status->color() }}">{{ $record->status->label() }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-10 text-gray-400">
                                        Waiting for students to scan the QR code...
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>
