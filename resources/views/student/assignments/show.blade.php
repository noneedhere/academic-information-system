<x-layouts.app :title="$assignment->title">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="page-title">{{ $assignment->title }}</h1>
                    <span class="badge-primary">{{ $assignment->subject?->name }}</span>
                </div>
                <p class="page-subtitle">By {{ $assignment->teacher?->name }} · Due {{ $assignment->due_at->format('d M Y, H:i') }}</p>
            </div>
            <a href="{{ route('student.assignments.index') }}" class="btn-secondary">Back to Assignments</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Instructions">
                <p class="text-sm text-gray-700 whitespace-pre-line leading-relaxed">{{ $assignment->instructions }}</p>
                @if ($assignment->attachment_url)
                    <div class="mt-4">
                        <a href="{{ $assignment->attachment_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary btn-sm">
                            Download Worksheet Attachment ↗
                        </a>
                    </div>
                @endif
            </x-card>

            <x-card title="{{ $submission ? 'Update Your Submission' : 'Submit Your Work' }}">
                <form method="POST" action="{{ route('student.assignments.submit', $assignment) }}" enctype="multipart/form-data" data-loading class="space-y-5">
                    @csrf

                    <div class="form-group">
                        <label for="answer_text" class="form-label">Answer / Notes</label>
                        <textarea id="answer_text" name="answer_text" rows="5" class="form-input"
                                  placeholder="Type your answer or submission notes here...">{{ old('answer_text', $submission?->answer_text) }}</textarea>
                        @error('answer_text') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="file" class="form-label">Attachment File <span class="text-gray-400 font-normal">(PDF, DOCX, ZIP, Image — max 5 MB)</span></label>
                        <input id="file" type="file" name="file" class="form-input file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700">
                        @if ($submission?->file_url)
                            <p class="text-xs text-gray-500 mt-1">
                                Current file: <a href="{{ $submission->file_url }}" target="_blank" class="text-primary-600 hover:underline">Download uploaded file ↗</a>
                            </p>
                        @endif
                        @error('file') <p class="form-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-primary">
                        {{ $submission ? 'Resubmit Assignment' : 'Submit Assignment' }}
                    </button>
                </form>
            </x-card>
        </div>

        {{-- Status & Grade Panel --}}
        <div class="lg:col-span-1">
            <x-card title="Submission Status">
                @if ($submission)
                    <div class="space-y-3 text-sm">
                        <div>
                            <p class="text-xs text-gray-400 uppercase font-semibold">Submitted</p>
                            <p class="font-medium text-gray-900 mt-0.5">{{ $submission->submitted_at->format('d M Y, H:i') }}</p>
                            <span class="badge-{{ $submission->is_late ? 'orange' : 'emerald' }} mt-1">
                                {{ $submission->is_late ? 'Late Submission' : 'On Time' }}
                            </span>
                        </div>
                        <div class="pt-3 border-t border-gray-100">
                            <p class="text-xs text-gray-400 uppercase font-semibold">Score</p>
                            @if ($submission->isGraded())
                                <p class="text-2xl font-bold text-emerald-600 mt-0.5">
                                    {{ $submission->score }} <span class="text-sm font-normal text-gray-400">/ {{ $assignment->max_score }}</span>
                                </p>
                                @if ($submission->feedback)
                                    <p class="text-xs text-gray-600 mt-2 p-2.5 rounded-lg bg-surface-50 border border-gray-100">
                                        <strong>Teacher Feedback:</strong> {{ $submission->feedback }}
                                    </p>
                                @endif
                            @else
                                <p class="text-sm text-gray-500 mt-0.5">Awaiting teacher grading</p>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="text-sm text-gray-500">You have not submitted this assignment yet.</p>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
