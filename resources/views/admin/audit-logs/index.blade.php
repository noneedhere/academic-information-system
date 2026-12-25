<x-layouts.app :title="'Audit Logs'">
    {{-- Page Header --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Audit Logs</h1>
            <p class="page-subtitle">Track sensitive administrative, billing, and attendance changes across the system</p>
        </div>
    </div>

    {{-- Filters --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
            <div class="form-group">
                <label for="action" class="form-label">Action</label>
                <select id="action" name="action" class="form-select">
                    <option value="">All Actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>
                            {{ $action }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="user_id" class="form-label">Actor</label>
                <select id="user_id" name="user_id" class="form-select">
                    <option value="">All Users</option>
                    @foreach ($users as $actor)
                        <option value="{{ $actor->id }}" {{ request('user_id') == $actor->id ? 'selected' : '' }}>
                            {{ $actor->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="date_from" class="form-label">From Date</label>
                <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="form-input">
            </div>
            <div class="form-group">
                <label for="date_to" class="form-label">To Date</label>
                <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="form-input">
            </div>
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}"
                       class="form-input" placeholder="Description...">
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                    Filter
                </button>
                @if (request()->hasAny(['action', 'user_id', 'date_from', 'date_to', 'search']))
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn-ghost">Clear</a>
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
                        <th>Time</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Subject</th>
                        <th>Description & Details</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap">
                                <p class="text-sm text-gray-900">{{ $log->created_at->format('d M Y') }}</p>
                                <p class="text-xs font-mono text-gray-400">{{ $log->created_at->format('H:i:s') }}</p>
                            </td>
                            <td>
                                @if ($log->user)
                                    <p class="font-medium text-gray-900 text-sm">{{ $log->user->name }}</p>
                                    <p class="text-xs text-gray-400">{{ $log->user->role?->name ?? 'User' }}</p>
                                @else
                                    <span class="text-sm text-gray-400">System</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge-{{ $log->actionColor() }} font-mono">{{ $log->action }}</span>
                            </td>
                            <td class="text-xs font-mono text-gray-600 whitespace-nowrap">
                                {{ $log->subjectLabel() }}
                            </td>
                            <td>
                                <p class="text-sm text-gray-800">{{ $log->description }}</p>
                                @if (!empty($log->properties))
                                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                                        @foreach ($log->properties as $key => $value)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-surface-100 text-[11px] text-gray-600 font-mono">
                                                {{ $key }}: {{ is_scalar($value) ? $value : json_encode($value) }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="text-xs font-mono text-gray-400 whitespace-nowrap">
                                {{ $log->ip_address ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12">
                                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <p class="text-gray-500 font-medium">No audit logs found</p>
                                <p class="text-sm text-gray-400 mt-1">Activity logs will appear here automatically as changes are made.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Pagination --}}
    @if ($logs->hasPages())
        <div class="pagination-wrapper mt-6">
            {{ $logs->links() }}
        </div>
    @endif
</x-layouts.app>
