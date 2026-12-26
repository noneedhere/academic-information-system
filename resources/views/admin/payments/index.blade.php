<x-layouts.app :title="'Payment Verification'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="page-title">Payment Verification</h1>
                    @if ($pendingCount > 0)
                        <span class="badge-amber">{{ $pendingCount }} Pending</span>
                    @endif
                </div>
                <p class="page-subtitle">Review student bank transfer proofs and monitor online gateway settlements</p>
            </div>
            <a href="{{ route('admin.bills.index') }}" class="btn-secondary">Back to Bills</a>
        </div>
    </div>

    {{-- Filters --}}
    <x-card class="mb-6">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="form-group">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All Statuses</option>
                    @foreach (App\Enums\PaymentStatus::cases() as $status)
                        <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="method" class="form-label">Method</label>
                <select id="method" name="method" class="form-select">
                    <option value="">All Methods</option>
                    <option value="bank_transfer" {{ request('method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="qris" {{ request('method') === 'qris' ? 'selected' : '' }}>QRIS Instant</option>
                    <option value="virtual_account" {{ request('method') === 'virtual_account' ? 'selected' : '' }}>Virtual Account</option>
                </select>
            </div>
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input id="search" type="text" name="search" value="{{ request('search') }}"
                       class="form-input" placeholder="Reference, student, or bill...">
            </div>
            <div class="form-group flex items-end gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if (request()->hasAny(['status', 'method', 'search']))
                    <a href="{{ route('admin.payments.index') }}" class="btn-ghost">Clear</a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Table --}}
    <x-card :padding="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Reference & Method</th>
                        <th>Student & Bill</th>
                        <th>Amount</th>
                        <th>Proof & Notes</th>
                        <th>Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="whitespace-nowrap">
                                <p class="font-mono text-xs font-semibold text-gray-900">{{ $payment->reference_code }}</p>
                                <span class="badge-sky mt-1">{{ $payment->methodLabel() }}</span>
                            </td>
                            <td>
                                <p class="font-medium text-gray-900">{{ $payment->student?->name ?? '—' }}</p>
                                <p class="text-xs text-gray-500">{{ $payment->bill?->title ?? '—' }}</p>
                            </td>
                            <td class="font-semibold text-gray-900 whitespace-nowrap">{{ $payment->formattedAmount() }}</td>
                            <td class="max-w-xs">
                                @if ($payment->proof_url)
                                    <a href="{{ $payment->proof_url }}" target="_blank" rel="noopener noreferrer"
                                       class="text-xs font-semibold text-primary-600 hover:underline">
                                        View Transfer Proof ↗
                                    </a>
                                @endif
                                @if ($payment->notes)
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $payment->notes }}</p>
                                @endif
                            </td>
                            <td>
                                <span class="badge-{{ $payment->status->color() }}">
                                    {{ $payment->status->label() }}
                                </span>
                                @if ($payment->verifier)
                                    <p class="text-xs text-gray-400 mt-1">by {{ $payment->verifier->name }}</p>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($payment->isPending())
                                    <form method="POST" action="{{ route('admin.payments.review', $payment) }}" class="inline-flex flex-col items-end gap-1.5 min-w-[168px]">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="admin_notes" placeholder="Optional note..."
                                               class="form-input text-xs py-1.5 px-2.5 w-44">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <button type="submit" name="decision" value="verify" class="btn-success btn-sm whitespace-nowrap">
                                                Verify
                                            </button>
                                            <button type="submit" name="decision" value="reject" class="btn-ghost btn-sm whitespace-nowrap text-red-600 hover:bg-red-50">
                                                Reject
                                            </button>
                                        </div>
                                    </form>
                                @elseif ($payment->bill && $payment->bill->status === App\Enums\BillStatus::Paid)
                                    <a href="{{ route('bills.receipt', $payment->bill) }}" class="btn-secondary btn-sm whitespace-nowrap">
                                        Receipt PDF
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">Reviewed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-12 text-gray-400">
                                No payment submissions yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    @if ($payments->hasPages())
        <div class="pagination-wrapper mt-6">
            {{ $payments->links() }}
        </div>
    @endif
</x-layouts.app>
