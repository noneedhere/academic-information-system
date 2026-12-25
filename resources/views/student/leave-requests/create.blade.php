<x-layouts.app :title="'New Leave Request'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Submit Leave Request</h1>
                <p class="page-subtitle">Send a digital sick note or permission request to your teacher</p>
            </div>
            <a href="{{ route('student.leave-requests.index') }}" class="btn-secondary">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                </svg>
                Back to Requests
            </a>
        </div>
    </div>

    <div class="max-w-3xl">
        <x-card title="Request Details" subtitle="Approved requests will automatically update your attendance status for that date">
            <form method="POST" action="{{ route('student.leave-requests.store') }}" enctype="multipart/form-data" data-loading class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Date --}}
                    <div class="form-group">
                        <label for="date" class="form-label">Date of Absence</label>
                        <input id="date" type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required class="form-input">
                        @error('date')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Type --}}
                    <div class="form-group">
                        <label for="type" class="form-label">Leave Type</label>
                        <select id="type" name="type" required class="form-select">
                            @foreach (App\Enums\LeaveRequestType::cases() as $type)
                                <option value="{{ $type->value }}" {{ old('type', 'sick') === $type->value ? 'selected' : '' }}>
                                    {{ $type->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('type')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Reason --}}
                <div class="form-group">
                    <label for="reason" class="form-label">Reason</label>
                    <textarea id="reason" name="reason" rows="4" required
                              class="form-input" placeholder="Explain the reason for your absence (minimum 5 characters)...">{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Attachment --}}
                <div class="form-group">
                    <label for="attachment" class="form-label">Supporting Document / Medical Note <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input id="attachment" type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf"
                           class="form-input file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                    <p class="text-xs text-gray-400 mt-1">Supported: JPG, PNG, WebP, or PDF (max 4 MB).</p>
                    @error('attachment')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Submit --}}
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                        Submit Request
                    </button>
                    <a href="{{ route('student.leave-requests.index') }}" class="btn-ghost">Cancel</a>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
