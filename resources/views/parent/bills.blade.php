<x-layouts.app :title="$student->name . ' — Bills'">
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">{{ $student->name }} — Bills & Payments</h1>
                <p class="page-subtitle">{{ $student->classroom?->name ?? 'Unassigned' }} · Pay online or download official receipts</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('parent.children.attendance', $student) }}" class="btn-secondary btn-sm">Attendance</a>
                <a href="{{ route('parent.children.grades', $student) }}" class="btn-secondary btn-sm">Grades & Schedule</a>
                <a href="{{ route('dashboard') }}" class="btn-ghost btn-sm">Dashboard</a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="stat-card"><div><p class="text-sm text-gray-500">Unpaid Amount</p><p class="text-2xl font-bold text-amber-600">Rp {{ number_format($unpaidAmount, 0, ',', '.') }}</p></div></div>
        <div class="stat-card"><div><p class="text-sm text-gray-500">Paid Amount</p><p class="text-2xl font-bold text-emerald-600">Rp {{ number_format($paidAmount, 0, ',', '.') }}</p></div></div>
    </div>

    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Amount</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bills as $bill)
                        <tr>
                            <td class="font-medium text-gray-900">{{ $bill->title }}</td>
                            <td class="font-semibold text-gray-900">{{ $bill->formattedAmount() }}</td>
                            <td>
                                <p class="text-sm">{{ $bill->due_date->format('d M Y') }}</p>
                                @if ($bill->is_overdue)
                                    <p class="text-xs text-red-500 font-medium">Overdue</p>
                                @endif
                            </td>
                            <td>
                                <span class="badge-{{ $bill->status->color() }}">{{ $bill->status->label() }}</span>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($bill->status === App\Enums\BillStatus::Paid)
                                    <a href="{{ route('bills.receipt', $bill) }}" class="btn-secondary btn-sm">Receipt PDF</a>
                                @elseif ($bill->latestPayment && $bill->latestPayment->isPending())
                                    <span class="text-xs text-amber-600 font-medium">Awaiting Verification</span>
                                @else
                                    <a href="{{ route('bills.pay.create', $bill) }}" class="btn-primary btn-sm">Pay Now</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-12 text-gray-400">No bills found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($bills->hasPages())
        <div class="pagination-wrapper mt-6">{{ $bills->links() }}</div>
    @endif
</x-layouts.app>
