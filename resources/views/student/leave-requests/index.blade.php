<x-layouts.app :title="'My Leave Requests'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">My Leave Requests</h1>
                <p class="page-subtitle">Submit digital sick notes or permission requests and track approval status</p>
            </div>
            <a href="{{ route('student.leave-requests.create') }}" class="btn-primary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Leave Request
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('student.leave-requests.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="form-group">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All Statuses</option>
                    @foreach (App\Enums\LeaveRequestStatus::cases() as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="type" class="form-label">Type</label>
                <select id="type" name="type" class="form-select">
                    <option value="">All Types</option>
                    @foreach (App\Enums\LeaveRequestType::cases() as $type)
                        <option value="{{ $type->value }}" {{ request('type') === $type->value ? 'selected' : '' }}>
                            {{ $type->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if (request()->hasAny(['status', 'type']))
                    <a href="{{ route('student.leave-requests.index') }}" class="btn-ghost">Clear</a>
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
                        <th>Date</th>
                        <th>Type</th>
                        <th>Reason & Attachment</th>
                        <th>Status</th>
                        <th>Reviewer Notes</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leaveRequests as $leaveRequest)
                        <tr>
                            <td class="whitespace-nowrap font-medium text-gray-900">
                                {{ $leaveRequest->date->format('d M Y') }}
                            </td>
                            <td>
                                <span class="badge-{{ $leaveRequest->type->color() }}">
                                    {{ $leaveRequest->type->label() }}
                                </span>
                            </td>
                            <td class="max-w-sm">
                                <p class="text-sm text-gray-800">{{ $leaveRequest->reason }}</p>
                                @if ($leaveRequest->attachment_url)
                                    <a href="{{ $leaveRequest->attachment_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1 text-xs font-medium text-primary-600 hover:underline mt-1">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                        </svg>
                                        View Attachment
                                    </a>
                                @endif
                            </td>
                            <td>
                                <span class="badge-{{ $leaveRequest->status->color() }}">
                                    {{ $leaveRequest->status->label() }}
                                </span>
                            </td>
                            <td class="text-sm text-gray-500">
                                @if ($leaveRequest->reviewer)
                                    <p class="text-xs font-medium text-gray-700">{{ $leaveRequest->reviewer->name }}</p>
                                @endif
                                <p>{{ $leaveRequest->review_notes ?? '—' }}</p>
                            </td>
                            <td>
                                <div class="flex items-center justify-end">
                                    @if ($leaveRequest->isPending())
                                        <form method="POST" action="{{ route('student.leave-requests.destroy', $leaveRequest) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn-ghost btn-sm text-red-600 hover:text-red-700 hover:bg-red-50"
                                                    data-confirm="Cancel this leave request?">
                                                Cancel
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-400">Reviewed</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12">
                                <p class="text-gray-500 font-medium">No leave requests found</p>
                                <p class="text-sm text-gray-400 mt-1">Submit a digital sick note or permission letter when you cannot attend class.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($leaveRequests->hasPages())
        <div class="pagination-wrapper mt-6">
            {{ $leaveRequests->links() }}
        </div>
    @endif
</x-layouts.app>
