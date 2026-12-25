<x-layouts.app :title="'Notifications'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Notifications</h1>
                <p class="page-subtitle">Stay updated with real-time attendance, leave request, and billing alerts</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
                   class="{{ $filter === 'all' ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                    All
                </a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                   class="{{ $filter === 'unread' ? 'btn-primary' : 'btn-secondary' }} btn-sm">
                    Unread ({{ $unreadCount }})
                </a>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}" class="inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-ghost btn-sm text-primary-600 hover:bg-primary-50">
                            Mark all as read
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Notification List --}}
    <x-card :padding="false">
        <div class="divide-y divide-gray-100">
            @forelse ($notifications as $notification)
                @php
                    $data = $notification->data;
                    $level = $data['level'] ?? 'sky';
                    $isUnread = is_null($notification->read_at);
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 px-5 py-4 {{ $isUnread ? 'bg-primary-50/40' : 'bg-white' }} hover:bg-surface-50 transition-colors">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <span class="mt-1 w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $isUnread ? 'bg-primary-600' : 'bg-gray-300' }}"></span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-gray-900">{{ $data['title'] ?? 'Notification' }}</p>
                                <span class="badge-{{ $level }} capitalize">{{ str_replace('_', ' ', $data['category'] ?? 'general') }}</span>
                                @if ($isUnread)
                                    <span class="badge-primary">New</span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-600 mt-1">{{ $data['message'] ?? '' }}</p>
                            <p class="text-xs text-gray-400 mt-1.5">{{ $notification->created_at->diffForHumans() }} · {{ $notification->created_at->format('d M Y, H:i') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-secondary btn-sm">
                                    {{ !empty($data['action_url']) ? 'Open' : 'Mark as Read' }}
                                </button>
                            </form>
                        @elseif (!empty($data['action_url']))
                            <a href="{{ $data['action_url'] }}" class="btn-ghost btn-sm">
                                Open →
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-14">
                    <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    <p class="text-gray-500 font-medium">No notifications found</p>
                    <p class="text-sm text-gray-400 mt-1">You're all caught up!</p>
                </div>
            @endforelse
        </div>
    </x-card>

    {{-- Pagination --}}
    @if ($notifications->hasPages())
        <div class="pagination-wrapper mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
</x-layouts.app>
