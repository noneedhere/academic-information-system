<x-layouts.app :title="'Import Users'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Import Users (CSV / Excel)</h1>
                <p class="page-subtitle">Bulk create student, teacher, or admin accounts from a CSV spreadsheet</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.users.import.template') }}" class="btn-secondary">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Download CSV Template
                </a>
                <a href="{{ route('admin.users.index') }}" class="btn-ghost">
                    Back to Users
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Upload Form --}}
        <div class="lg:col-span-2 space-y-6">
            <x-card title="Upload CSV File" subtitle="Upload a CSV file saved from Microsoft Excel, Google Sheets, or LibreOffice">
                <form method="POST" action="{{ route('admin.users.import.store') }}" enctype="multipart/form-data" data-loading class="space-y-6">
                    @csrf

                    {{-- CSV File --}}
                    <div class="form-group">
                        <label for="file" class="form-label">CSV File</label>
                        <input id="file" type="file" name="file" accept=".csv,.txt" required
                               class="form-input file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100">
                        <p class="text-xs text-gray-400 mt-1">Maximum file size: 5 MB. Supports both comma (<code>,</code>) and semicolon (<code>;</code>) delimiters.</p>
                        @error('file')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Default Password --}}
                    <div class="form-group">
                        <label for="default_password" class="form-label">Default Password</label>
                        <input id="default_password" type="text" name="default_password"
                               value="{{ old('default_password', 'password123') }}" required
                               class="form-input" placeholder="Minimum 8 characters">
                        <p class="text-xs text-gray-400 mt-1">Applied to any row where the <code>password</code> column is left blank.</p>
                        @error('default_password')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Skip Duplicates --}}
                    <div class="form-group">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="skip_duplicates" value="1"
                                   {{ old('_token') ? (old('skip_duplicates') ? 'checked' : '') : 'checked' }}
                                   class="w-4 h-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                            <span class="text-sm font-medium text-gray-700">Skip existing users (matching email or username)</span>
                        </label>
                        <p class="text-xs text-gray-400 mt-1">When checked, existing accounts are skipped instead of reported as errors.</p>
                    </div>

                    {{-- Submit --}}
                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" class="btn-primary">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                            Start Import
                        </button>
                        <a href="{{ route('admin.users.index') }}" class="btn-ghost">Cancel</a>
                    </div>
                </form>
            </x-card>

            {{-- Import Result / Row Errors --}}
            @if (session('import_summary'))
                @php
                    $summary = session('import_summary');
                @endphp
                <x-card title="Import Summary" subtitle="Detailed breakdown of the last upload">
                    <div class="grid grid-cols-3 gap-3 mb-4">
                        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-100 text-center">
                            <p class="text-xs font-medium text-emerald-700">Imported</p>
                            <p class="text-xl font-bold text-emerald-700">{{ $summary['imported'] }}</p>
                        </div>
                        <div class="p-3 rounded-lg bg-amber-50 border border-amber-100 text-center">
                            <p class="text-xs font-medium text-amber-700">Skipped</p>
                            <p class="text-xl font-bold text-amber-700">{{ $summary['skipped'] }}</p>
                        </div>
                        <div class="p-3 rounded-lg bg-red-50 border border-red-100 text-center">
                            <p class="text-xs font-medium text-red-700">Failed</p>
                            <p class="text-xl font-bold text-red-700">{{ $summary['failed'] }}</p>
                        </div>
                    </div>

                    @if (!empty($summary['errors']))
                        <div class="overflow-x-auto -mx-5 -mb-5">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th class="w-20">Row</th>
                                        <th>Identifier</th>
                                        <th>Validation Errors</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($summary['errors'] as $err)
                                        <tr>
                                            <td class="font-mono text-xs text-gray-500">#{{ $err['row'] }}</td>
                                            <td class="font-medium text-gray-900">{{ $err['identifier'] }}</td>
                                            <td class="text-sm text-red-600">
                                                <ul class="list-disc list-inside space-y-0.5">
                                                    @foreach ($err['messages'] as $msg)
                                                        <li>{{ $msg }}</li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>
            @endif
        </div>

        {{-- Format Guide --}}
        <div class="lg:col-span-1">
            <x-card title="CSV Column Guide" subtitle="Supported headers and rules">
                <div class="space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                        <code class="text-xs font-semibold text-primary-700 bg-primary-50 px-1.5 py-0.5 rounded">name</code>
                        <span class="text-xs text-gray-500 text-right">Required · Full name</span>
                    </div>
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                        <code class="text-xs font-semibold text-primary-700 bg-primary-50 px-1.5 py-0.5 rounded">username</code>
                        <span class="text-xs text-gray-500 text-right">Required · Unique, alpha-dash</span>
                    </div>
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                        <code class="text-xs font-semibold text-primary-700 bg-primary-50 px-1.5 py-0.5 rounded">email</code>
                        <span class="text-xs text-gray-500 text-right">Required · Unique email</span>
                    </div>
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                        <code class="text-xs font-semibold text-gray-700 bg-gray-100 px-1.5 py-0.5 rounded">role</code>
                        <span class="text-xs text-gray-500 text-right">Optional · student / teacher / head_admin (default: student)</span>
                    </div>
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                        <code class="text-xs font-semibold text-gray-700 bg-gray-100 px-1.5 py-0.5 rounded">classroom</code>
                        <span class="text-xs text-gray-500 text-right">Optional · Exact class name (students only)</span>
                    </div>
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                        <code class="text-xs font-semibold text-gray-700 bg-gray-100 px-1.5 py-0.5 rounded">phone</code>
                        <span class="text-xs text-gray-500 text-right">Optional · Max 20 chars</span>
                    </div>
                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-gray-100">
                        <code class="text-xs font-semibold text-gray-700 bg-gray-100 px-1.5 py-0.5 rounded">address</code>
                        <span class="text-xs text-gray-500 text-right">Optional · Max 500 chars</span>
                    </div>
                    <div class="flex items-start justify-between gap-2">
                        <code class="text-xs font-semibold text-gray-700 bg-gray-100 px-1.5 py-0.5 rounded">password</code>
                        <span class="text-xs text-gray-500 text-right">Optional · Min 8 chars (uses default if blank)</span>
                    </div>
                </div>

                @if ($classrooms->isNotEmpty())
                    <div class="mt-5 pt-4 border-t border-gray-100">
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Available Classrooms</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($classrooms as $classroom)
                                <span class="badge-sky">{{ $classroom->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
