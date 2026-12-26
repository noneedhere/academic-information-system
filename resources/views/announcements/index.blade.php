<x-layouts.app :title="'Announcements & Calendar'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Announcements & Academic Calendar</h1>
                <p class="page-subtitle">Official school notices, exam dates, and classroom updates</p>
            </div>
            @can('create', App\Models\Announcement::class)
                <a href="{{ route('announcements.create') }}" class="btn-primary">New Announcement</a>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Announcement Feed --}}
        <div class="lg:col-span-2 space-y-4">
            <x-card>
                <form method="GET" action="{{ route('announcements.index') }}" class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-input flex-1" placeholder="Search notices or events...">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-600 whitespace-nowrap">
                        <input type="checkbox" name="calendar_only" value="1" {{ request()->boolean('calendar_only') ? 'checked' : '' }}
                               class="w-4 h-4 rounded border-gray-300 text-primary-600">
                        Calendar Events Only
                    </label>
                    <button type="submit" class="btn-primary">Filter</button>
                    @if (request()->hasAny(['search', 'calendar_only']))
                        <a href="{{ route('announcements.index') }}" class="btn-ghost">Clear</a>
                    @endif
                </form>
            </x-card>

            @forelse ($announcements as $announcement)
                <x-card>
                    <div class="flex items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($announcement->is_pinned)
                                    <span class="badge-amber">Pinned</span>
                                @endif
                                <span class="badge-primary">{{ $announcement->targetLabel() }}</span>
                                @if ($announcement->classroom)
                                    <span class="badge-sky">{{ $announcement->classroom->name }}</span>
                                @endif
                                @if ($announcement->event_date)
                                    <span class="badge-emerald">Event: {{ $announcement->event_date->format('d M Y') }}</span>
                                @endif
                            </div>
                            <h3 class="text-base font-bold text-gray-900 pt-1">{{ $announcement->title }}</h3>
                            <p class="text-xs text-gray-400">
                                Posted by {{ $announcement->author?->name }} · {{ $announcement->published_at->format('d M Y, H:i') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-1 flex-shrink-0">
                            @can('update', $announcement)
                                <a href="{{ route('announcements.edit', $announcement) }}" class="btn-ghost btn-sm">Edit</a>
                            @endcan
                            @can('delete', $announcement)
                                <form method="POST" action="{{ route('announcements.destroy', $announcement) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-ghost btn-sm text-red-600 hover:bg-red-50"
                                            data-confirm="Delete this announcement?">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </div>

                    <div class="mt-3 text-sm text-gray-700 whitespace-pre-line leading-relaxed">{{ $announcement->content }}</div>
                </x-card>
            @empty
                <x-card>
                    <div class="text-center py-12 text-gray-400">
                        <p class="font-medium text-gray-500">No announcements yet.</p>
                    </div>
                </x-card>
            @endforelse

            @if ($announcements->hasPages())
                <div class="pagination-wrapper">{{ $announcements->links() }}</div>
            @endif
        </div>

        {{-- Academic Calendar Upcoming Events --}}
        <div class="lg:col-span-1">
            <x-card title="Academic Calendar" subtitle="Upcoming key dates">
                @if ($upcomingEvents->isEmpty())
                    <p class="text-sm text-gray-400 text-center py-6">No upcoming calendar events scheduled.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($upcomingEvents as $event)
                            <div class="flex items-start gap-3 p-3 rounded-xl bg-surface-50 border border-gray-100">
                                <div class="flex-shrink-0 w-12 text-center rounded-lg bg-primary-600 text-white py-1.5">
                                    <p class="text-[10px] uppercase font-semibold">{{ $event->event_date->format('M') }}</p>
                                    <p class="text-base font-bold leading-tight">{{ $event->event_date->format('d') }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900">{{ $event->title }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $event->targetLabel() }}{{ $event->classroom ? ' · '.$event->classroom->name : '' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
