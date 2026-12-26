<x-layouts.app :title="'Learning Materials'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Learning Materials</h1>
                <p class="page-subtitle">Course handouts, slides, and curated study links</p>
            </div>
            @can('create', App\Models\Material::class)
                <a href="{{ route('materials.create') }}" class="btn-primary">Upload Material</a>
            @endcan
        </div>
    </div>

    <x-card class="mb-6">
        <form method="GET" action="{{ route('materials.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="form-group">
                <label for="subject_id" class="form-label">Subject</label>
                <select id="subject_id" name="subject_id" class="form-select">
                    <option value="">All Subjects</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ request('subject_id') == $subject->id ? 'selected' : '' }}>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @if (!Auth::user()->isStudent())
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
            @endif
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}" class="form-input" placeholder="Material title...">
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if (request()->hasAny(['subject_id', 'classroom_id', 'search']))
                    <a href="{{ route('materials.index') }}" class="btn-ghost">Clear</a>
                @endif
            </div>
        </form>
    </x-card>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse ($materials as $material)
            <x-card>
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="badge-primary">{{ $material->subject?->name }}</span>
                            <span class="badge-sky">{{ $material->classroom?->name }}</span>
                        </div>
                        <h3 class="text-base font-bold text-gray-900 pt-1">{{ $material->title }}</h3>
                        <p class="text-xs text-gray-400">By {{ $material->teacher?->name }} · {{ $material->created_at->format('d M Y') }}</p>
                    </div>
                    @can('delete', $material)
                        <form method="POST" action="{{ route('materials.destroy', $material) }}" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-ghost btn-sm text-red-600 hover:bg-red-50"
                                    data-confirm="Delete this learning material?">Delete</button>
                        </form>
                    @endcan
                </div>

                @if ($material->description)
                    <p class="text-sm text-gray-600 mt-3">{{ $material->description }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-2 mt-4 pt-3 border-t border-gray-100">
                    @if ($material->file_url)
                        <a href="{{ $material->file_url }}" target="_blank" rel="noopener noreferrer" class="btn-primary btn-sm">
                            Download File ↗
                        </a>
                    @endif
                    @if ($material->external_url)
                        <a href="{{ $material->external_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm">
                            Open Resource Link ↗
                        </a>
                    @endif
                </div>
            </x-card>
        @empty
            <div class="md:col-span-2">
                <x-card>
                    <div class="text-center py-12 text-gray-400">No learning materials available yet.</div>
                </x-card>
            </div>
        @endforelse
    </div>

    @if ($materials->hasPages())
        <div class="pagination-wrapper mt-6">{{ $materials->links() }}</div>
    @endif
</x-layouts.app>
