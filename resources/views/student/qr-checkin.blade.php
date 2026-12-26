<x-layouts.app :title="'QR Check-In'">
    {{-- Page Header --}}
    <div class="page-header">
        <h1 class="page-title">QR Attendance Check-In</h1>
        <p class="page-subtitle">Submit the live rotating code shown on your teacher's screen to record attendance</p>
    </div>

    <div class="max-w-2xl">
        <x-card title="Live Check-In" subtitle="Attendance is automatically marked Present or Late based on session cutoff time">
            @if ($activeSessions->isEmpty() && !$prefilledSessionId)
                <div class="text-center py-10">
                    <p class="text-gray-600 font-medium">No active QR attendance sessions available right now.</p>
                    <p class="text-sm text-gray-400 mt-1">Wait for your teacher to start a live QR session for your classroom.</p>
                </div>
            @else
                <form method="POST" action="{{ route('student.qr-checkin.submit') }}" data-loading class="space-y-5">
                    @csrf

                    <div class="form-group">
                        <label for="session_id" class="form-label">Active Session</label>
                        <select id="session_id" name="session_id" required class="form-select">
                            <option value="">Select active session</option>
                            @foreach ($activeSessions as $session)
                                <option value="{{ $session->id }}"
                                    {{ old('session_id', $prefilledSessionId) == $session->id ? 'selected' : '' }}>
                                    {{ $session->classroom?->name ?? 'All Students' }} — {{ $session->teacher?->name }} ({{ $session->date->format('d M Y') }}, Late after {{ substr($session->late_after, 0, 5) }})
                                </option>
                            @endforeach
                        </select>
                        @error('session_id')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="token" class="form-label">Live QR Code (8 characters)</label>
                        <input id="token" type="text" name="token"
                               value="{{ old('token', $prefilledToken) }}"
                               required maxlength="32" autocomplete="off"
                               class="form-input font-mono text-lg tracking-widest uppercase"
                               placeholder="e.g. A1B2C3D4">
                        @error('token')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn-primary">
                        Check In Now
                    </button>
                </form>
            @endif
        </x-card>
    </div>
</x-layouts.app>
