<x-layouts.app :title="'Leave Requests'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="page-title">Leave Requests</h1>
                    @if ($pendingCount > 0)
                        <span class="badge-amber">{{ $pendingCount }} Pending</span>
                    @endif
                </div>
                <p class="page-subtitle">Review student sick notes and permission letters — approving automatically syncs attendance</p>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('leave-requests.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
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
            <div class="form-group">
                <label for="classroom_id" class="form-label">Classroom</label>
                <select id="classroom_id" name="classroom_id" class="form-select">
                    <option value="">All Classrooms</option>
                    @foreach ($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" {{ request('classroom_id') == $classroom->id ? 'selected' : '' }}>
                            {{ $classroom->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="search" class="form-label">Search Student</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}"
                       class="form-input" placeholder="Student name...">
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if (request()->hasAny(['status', 'type', 'classroom_id', 'search']))
                    <a href="{{ route('leave-requests.index') }}" class="btn-ghost">Clear</a>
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
                        <th>Student</th>
                        <th>Date & Type</th>
                        <th>Reason & Attachment</th>
                        <th>Status</th>
                        <th class="text-right">Review Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leaveRequests as $leaveRequest)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $leaveRequest->student->profile_photo_url }}" alt="{{ $leaveRequest->student->name }}"
                                         class="w-8 h-8 rounded-full object-cover">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $leaveRequest->student->name }}</p>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="text-xs text-gray-400">{{ $leaveRequest->student->username }}</span>
                                            @if ($leaveRequest->student->classroom)
                                                <span class="badge-sky">{{ $leaveRequest->student->classroom->name }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="font-medium text-gray-900">{{ $leaveRequest->date->format('d M Y') }}</p>
                                <span class="badge-{{ $leaveRequest->type->color() }} mt-1">
                                    {{ $leaveRequest->type->label() }}
                                </span>
                            </td>
                            <td class="max-w-xs">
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
                                @if ($leaveRequest->reviewer)
                                    <p class="text-xs text-gray-400 mt-1">by {{ $leaveRequest->reviewer->name }}</p>
                                @endif
                                @if ($leaveRequest->review_notes)
                                    <p class="text-xs text-gray-500 mt-0.5 max-w-[180px] truncate" title="{{ $leaveRequest->review_notes }}">
                                        "{{ $leaveRequest->review_notes }}"
                                    </p>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($leaveRequest->isPending())
                                    <form method="POST" action="{{ route('leave-requests.review', $leaveRequest) }}" class="inline-flex flex-col items-end gap-1.5 min-w-[168px]">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="review_notes" placeholder="Optional note..."
                                               class="form-input text-xs py-1.5 px-2.5 w-44">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button type="submit" name="decision" value="approve"
                                                    class="btn-success btn-sm whitespace-nowrap"
                                                    title="Approve and sync attendance">
                                                Approve
                                            </button>
                                            <button type="submit" name="decision" value="reject"
                                                    class="btn-ghost btn-sm whitespace-nowrap text-red-600 hover:bg-red-50"
                                                    title="Reject request">
                                                Reject
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">
                                        {{ $leaveRequest->reviewed_at?->format('d M Y H:i') ?? 'Completed' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12">
                                <p class="text-gray-500 font-medium">No leave requests found</p>
                                <p class="text-sm text-gray-400 mt-1">Student leave requests will appear here for review.</p>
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
