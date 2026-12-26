<x-layouts.app :title="'Recurring SPP Templates'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Recurring SPP Templates</h1>
                <p class="page-subtitle">Automatically generate monthly tuition bills on a schedule (via <code>siakad:generate-recurring-bills</code>)</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.bills.index') }}" class="btn-secondary">Back to Bills</a>
                <a href="{{ route('admin.recurring-bills.create') }}" class="btn-primary">Add Template</a>
            </div>
        </div>
    </div>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title Pattern</th>
                        <th>Target</th>
                        <th>Amount</th>
                        <th>Schedule</th>
                        <th>Last Run</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td>
                                <p class="font-medium text-gray-900">{{ $template->title_pattern }}</p>
                                <p class="text-xs text-gray-400">Preview: {{ $template->renderTitle() }}</p>
                            </td>
                            <td><span class="badge-sky">{{ $template->targetSummary() }}</span></td>
                            <td class="font-semibold text-gray-900 whitespace-nowrap">{{ $template->formattedAmount() }}</td>
                            <td class="text-sm text-gray-600 whitespace-nowrap">
                                Day {{ $template->day_of_month }} · Due +{{ $template->due_days_after }}d
                            </td>
                            <td class="font-mono text-xs text-gray-500">{{ $template->last_generated_month ?? 'Never' }}</td>
                            <td>
                                @if ($template->is_active)
                                    <span class="badge-emerald">Active</span>
                                @else
                                    <span class="badge bg-gray-100 text-gray-600">Paused</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <form method="POST" action="{{ route('admin.recurring-bills.run', $template) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn-ghost btn-sm text-primary-600 hover:bg-primary-50"
                                                data-confirm="Generate bills for {{ now()->format('F Y') }} using this template now?">
                                            Run Now
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.recurring-bills.toggle', $template) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-ghost btn-sm">
                                            {{ $template->is_active ? 'Pause' : 'Resume' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.recurring-bills.destroy', $template) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm text-red-600 hover:bg-red-50"
                                                data-confirm="Delete this recurring template?">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-gray-400">No recurring SPP templates configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($templates->hasPages())
        <div class="pagination-wrapper mt-6">{{ $templates->links() }}</div>
    @endif
</x-layouts.app>
