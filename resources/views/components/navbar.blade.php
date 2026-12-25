{{-- Top Navbar --}}
<header class="sticky top-0 z-20 bg-white/80 backdrop-blur-md border-b border-gray-200/80">
    <div class="flex items-center justify-between px-4 sm:px-6 lg:px-8 h-16">
        {{-- Left: Mobile menu + Page info --}}
        <div class="flex items-center gap-3">
            {{-- Mobile hamburger --}}
            <button id="sidebar-open" class="lg:hidden p-2 -ml-2 rounded-lg hover:bg-gray-100 transition-colors text-gray-500">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>

            {{-- Breadcrumb / Page title --}}
            <div>
                <h2 class="text-lg font-semibold text-gray-900">{{ $title ?? '' }}</h2>
            </div>
        </div>

        {{-- Right: Clock + Notifications + User --}}
        <div class="flex items-center gap-4">
            {{-- Real-time clock --}}
            <div class="hidden sm:flex items-center gap-2 text-sm text-gray-500">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span id="realtime-clock" class="font-mono tabular-nums">--:--:--</span>
            </div>

            {{-- Real-time Notification Bell --}}
            @php
                $unreadNotificationCount = Auth::user()->unreadNotifications()->count();
            @endphp
            <a href="{{ route('notifications.index') }}"
               id="notification-bell"
               data-unread-url="{{ route('notifications.unread-count') }}"
               class="relative p-2 rounded-lg text-gray-500 hover:text-primary-600 hover:bg-gray-100 transition-colors"
               title="Notifications">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
                <span id="notification-badge"
                      class="{{ $unreadNotificationCount > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center leading-none">
                    {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                </span>
            </a>

            {{-- User dropdown --}}
            <div class="flex items-center gap-3">
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-medium text-gray-700">{{ Auth::user()->name }}</p>
                    <p class="text-xs text-gray-400">{{ Auth::user()->role->name }}</p>
                </div>
                <a href="{{ route('profile.show') }}">
                    <img src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}"
                         class="w-9 h-9 rounded-full object-cover ring-2 ring-gray-200 hover:ring-primary-300 transition-all">
                </a>
            </div>
        </div>
    </div>
</header>
