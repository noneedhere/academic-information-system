<x-layouts.app :title="'Edit Announcement'">
    <div class="page-header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Edit Announcement</h1>
                <p class="page-subtitle">Update {{ $announcement->title }}</p>
            </div>
            <a href="{{ route('announcements.index') }}" class="btn-secondary">Back</a>
        </div>
    </div>

    <div class="max-w-3xl">
        <x-card title="Announcement Content">
            <form method="POST" action="{{ route('announcements.update', $announcement) }}" data-loading class="space-y-5">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="title" class="form-label">Title</label>
                    <input id="title" type="text" name="title" value="{{ old('title', $announcement->title) }}" required class="form-input">
                    @error('title') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="form-group">
                        <label for="target_role" class="form-label">Target Audience</label>
                        <select id="target_role" name="target_role" required class="form-select">
                            @foreach (App\Models\Announcement::TARGET_ROLES as $slug => $label)
                                <option value="{{ $slug }}" {{ old('target_role', $announcement->target_role) === $slug ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('target_role') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="classroom_id" class="form-label">Classroom <span class="text-gray-400 font-normal">(optional)</span></label>
                        <select id="classroom_id" name="classroom_id" class="form-select">
                            <option value="">All Classrooms</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" {{ old('classroom_id', $announcement->classroom_id) == $classroom->id ? 'selected' : '' }}>
                                    {{ $classroom->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="event_date" class="form-label">Calendar Event Date <span class="text-gray-400 font-normal">(optional)</span></label>
                        <input id="event_date" type="date" name="event_date" value="{{ old('event_date', $announcement->event_date?->format('Y-m-d')) }}" class="form-input">
                        @error('event_date') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="content" class="form-label">Message</label>
                    <textarea id="content" name="content" rows="5" required class="form-input">{{ old('content', $announcement->content) }}</textarea>
                    @error('content') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" name="is_pinned" value="1" {{ old('is_pinned', $announcement->is_pinned) ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                    <span class="text-sm font-medium text-gray-700">Pin this announcement to the top of dashboards</span>
                </label>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">Update</button>
                    <a href="{{ route('announcements.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
