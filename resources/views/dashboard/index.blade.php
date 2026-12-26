<x-layouts.app :title="'Dashboard'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="page-title">Welcome, {{ $user->name }}!</h1>
                <p class="page-subtitle">{{ $currentDate }}</p>
            </div>
            <span class="badge-primary">
                <svg class="w-3.5 h-3.5 mr-1" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
                {{ $roleName }}
            </span>
        </div>
    </div>

    {{-- Latest Announcements Strip --}}
    @if (isset($recentAnnouncements) && $recentAnnouncements->isNotEmpty())
        <div class="mb-6">
            <x-card title="School Announcements" subtitle="Latest notices & upcoming calendar dates" :padding="false">
                <x-slot:headerActions>
                    <a href="{{ route('announcements.index') }}" class="btn-ghost btn-sm">View All →</a>
                </x-slot:headerActions>
                <div class="divide-y divide-gray-100">
                    @foreach ($recentAnnouncements as $announcement)
                        <div class="px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($announcement->is_pinned)
                                        <span class="badge-amber">Pinned</span>
                                    @endif
                                    @if ($announcement->event_date)
                                        <span class="badge-emerald">{{ $announcement->event_date->format('d M Y') }}</span>
                                    @endif
                                    <p class="text-sm font-semibold text-gray-900 truncate">{{ $announcement->title }}</p>
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5 truncate">{{ $announcement->content }}</p>
                            </div>
                            <span class="text-xs text-gray-400 whitespace-nowrap">{{ $announcement->published_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>
    @endif

    {{-- Role-specific dashboard content --}}
    @if ($roleSlug === 'student')
        @include('dashboard.partials._student')
    @elseif ($roleSlug === 'teacher')
        @include('dashboard.partials._teacher')
    @elseif ($roleSlug === 'head_admin')
        @include('dashboard.partials._admin')
    @elseif ($roleSlug === 'parent')
        @include('dashboard.partials._parent')
    @endif
</x-layouts.app>
