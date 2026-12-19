<x-layouts.app :title="'Edit Academic Year'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Edit Academic Year</h1>
                <p class="page-subtitle">Update details for {{ $academicYear->name }}</p>
            </div>
            <a href="{{ route('admin.academic-years.index') }}" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                Back to Academic Years
            </a>
        </div>
    </div>

    <div class="max-w-3xl">
        <x-card title="Academic Year Information" subtitle="Update the academic year label and date range">
            <form method="POST" action="{{ route('admin.academic-years.update', $academicYear) }}" data-loading class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Name --}}
                <div class="form-group">
                    <label for="name" class="form-label">Academic Year Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $academicYear->name) }}" required
                           class="form-input" placeholder="e.g. 2026/2027">
                    @error('name')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Date Range --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input id="start_date" type="date" name="start_date"
                               value="{{ old('start_date', $academicYear->start_date->format('Y-m-d')) }}" required
                               class="form-input">
                        @error('start_date')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="end_date" class="form-label">End Date</label>
                        <input id="end_date" type="date" name="end_date"
                               value="{{ old('end_date', $academicYear->end_date->format('Y-m-d')) }}" required
                               class="form-input">
                        @error('end_date')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Active Toggle --}}
                <div class="form-group">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $academicYear->is_active) ? 'checked' : '' }}
                               class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <span class="text-sm font-medium text-gray-700">Set as active academic year</span>
                    </label>
                    <p class="text-xs text-gray-400 mt-1">Activating this academic year will automatically deactivate other academic years.</p>
                    @error('is_active')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Submit --}}
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        Update Academic Year
                    </button>
                    <a href="{{ route('admin.academic-years.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
