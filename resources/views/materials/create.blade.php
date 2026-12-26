<x-layouts.app :title="'Upload Learning Material'">
    <div class="page-header">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="page-title">Upload Learning Material</h1>
                <p class="page-subtitle">Share study files or external resource links with a classroom</p>
            </div>
            <a href="{{ route('materials.index') }}" class="btn-secondary">Back</a>
        </div>
    </div>

    <div class="max-w-3xl">
        <x-card title="Material Details">
            <form method="POST" action="{{ route('materials.store') }}" enctype="multipart/form-data" data-loading class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="classroom_id" class="form-label">Classroom</label>
                        <select id="classroom_id" name="classroom_id" required class="form-select">
                            <option value="">Select classroom</option>
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" {{ old('classroom_id') == $classroom->id ? 'selected' : '' }}>
                                    {{ $classroom->name }} ({{ $classroom->academicYear->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('classroom_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-group">
                        <label for="subject_id" class="form-label">Subject</label>
                        <select id="subject_id" name="subject_id" required class="form-select">
                            <option value="">Select subject</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}" {{ old('subject_id') == $subject->id ? 'selected' : '' }}>
                                    {{ $subject->code }} — {{ $subject->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('subject_id') <p class="form-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="form-group">
                    <label for="title" class="form-label">Title</label>
                    <input id="title" type="text" name="title" value="{{ old('title') }}" required class="form-input" placeholder="e.g. Chapter 3 — Quadratic Equations Slides">
                    @error('title') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea id="description" name="description" rows="3" class="form-input">{{ old('description') }}</textarea>
                </div>

                <div class="form-group">
                    <label for="file" class="form-label">Upload File <span class="text-gray-400 font-normal">(PDF, DOCX, PPTX, ZIP, Image — max 10 MB)</span></label>
                    <input id="file" type="file" name="file" class="form-input file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700">
                    @error('file') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="external_url" class="form-label">External Link <span class="text-gray-400 font-normal">(optional, e.g. YouTube / Google Drive)</span></label>
                    <input id="external_url" type="url" name="external_url" value="{{ old('external_url') }}" class="form-input" placeholder="https://...">
                    @error('external_url') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">Upload Material</button>
                    <a href="{{ route('materials.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
