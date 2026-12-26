<x-layouts.app :title="'Add Subject'">
    <div class="page-header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Add Subject</h1>
                <p class="page-subtitle">Register a new course or subject</p>
            </div>
            <a href="{{ route('admin.subjects.index') }}" class="btn-secondary">Back to Subjects</a>
        </div>
    </div>

    <div class="max-w-2xl">
        <x-card title="Subject Details">
            <form method="POST" action="{{ route('admin.subjects.store') }}" data-loading class="space-y-5">
                @csrf
                <div class="form-group">
                    <label for="code" class="form-label">Subject Code</label>
                    <input id="code" type="text" name="code" value="{{ old('code') }}" required class="form-input uppercase" placeholder="e.g. MAT-10">
                    @error('code') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label for="name" class="form-label">Subject Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required class="form-input" placeholder="e.g. Mathematics">
                    @error('name') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-group">
                    <label for="description" class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea id="description" name="description" rows="3" class="form-input">{{ old('description') }}</textarea>
                    @error('description') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center gap-3">
                    <button type="submit" class="btn-primary">Create Subject</button>
                    <a href="{{ route('admin.subjects.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
