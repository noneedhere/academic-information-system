<x-layouts.app :title="'Pay Bill'">
    {{-- Page Header --}}
    <div class="page-header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="page-title">Pay Bill</h1>
                <p class="page-subtitle">Choose instant online payment or upload a bank transfer receipt</p>
            </div>
            <a href="{{ Auth::user()->isParent() ? route('parent.children.bills', $bill->student_id) : route('bills.index') }}" class="btn-secondary">
                Back to Bills
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Payment Form --}}
        <div class="lg:col-span-2">
            <x-card title="Select Payment Method" subtitle="Instant QRIS / Virtual Account settles immediately; Bank Transfer is verified by Head Admin">
                <form id="payment-checkout-form" method="POST" action="{{ route('bills.pay.store', $bill) }}" enctype="multipart/form-data" data-loading class="space-y-6">
                    @csrf

                    <div class="form-group">
                        <label for="payment_method" class="form-label">Payment Method</label>
                        <select id="payment_method" name="method" required class="form-select">
                            <option value="qris" {{ old('method', 'qris') === 'qris' ? 'selected' : '' }}>
                                QRIS Instant (Auto-Verified Sandbox)
                            </option>
                            <option value="virtual_account" {{ old('method') === 'virtual_account' ? 'selected' : '' }}>
                                Virtual Account — BCA / Mandiri / BRI (Auto-Verified Sandbox)
                            </option>
                            <option value="bank_transfer" {{ old('method') === 'bank_transfer' ? 'selected' : '' }}>
                                Manual Bank Transfer (Upload Receipt Proof)
                            </option>
                        </select>
                        @error('method')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Transfer Proof Fields (visible when bank_transfer selected) --}}
                    <div id="bank-transfer-fields" class="{{ old('method') === 'bank_transfer' ? '' : 'hidden' }} space-y-4 p-4 rounded-xl bg-surface-50 border border-gray-200">
                        <div class="text-xs text-gray-600 space-y-1">
                            <p class="font-semibold text-gray-800">School Bank Account Details</p>
                            <p>Bank Mandiri · Acc No: <span class="font-mono font-semibold">130-00-2026-8899</span> · a.n. Yayasan SIAKAD</p>
                        </div>

                        <div class="form-group">
                            <label for="proof" class="form-label">Transfer Receipt Proof</label>
                            <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                   class="form-input file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700">
                            <p class="text-xs text-gray-400 mt-1">JPG, PNG, WebP, or PDF (max 4 MB).</p>
                            @error('proof')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="notes" class="form-label">Transfer Note <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input id="notes" type="text" name="notes" value="{{ old('notes') }}"
                                   class="form-input" placeholder="e.g. Transferred from BCA a.n. Budi">
                            @error('notes')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="amount" class="form-label">Payment Amount (Rp) <span class="text-gray-400 font-normal">(full or installment)</span></label>
                        <input id="amount" type="number" name="amount"
                               value="{{ old('amount', $bill->remainingAmount()) }}"
                               min="1" max="{{ $bill->remainingAmount() }}" step="0.01" required class="form-input">
                        <p class="text-xs text-gray-400 mt-1">
                            Remaining balance: <strong>{{ $bill->formattedRemainingAmount() }}</strong>. You may pay in full or submit a partial installment.
                        </p>
                        @error('amount')
                            <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" class="btn-primary">
                            Submit Payment
                        </button>
                    </div>
                </form>
            </x-card>
        </div>

        {{-- Bill Summary --}}
        <div class="lg:col-span-1">
            <x-card title="Bill Summary">
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-semibold">Bill Title</p>
                        <p class="font-semibold text-gray-900 mt-0.5">{{ $bill->title }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-semibold">Student</p>
                        <p class="text-gray-800 mt-0.5">{{ $bill->student?->name }}</p>
                        @if ($bill->student?->classroom)
                            <span class="badge-sky mt-1">{{ $bill->student->classroom->name }}</span>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-semibold">Due Date</p>
                        <p class="text-gray-800 mt-0.5">{{ $bill->due_date->format('d M Y') }}</p>
                    </div>
                    <div class="pt-3 border-t border-gray-100 space-y-1">
                        <div class="flex justify-between text-xs text-gray-500">
                            <span>Original Amount</span>
                            <span>{{ $bill->formattedAmount() }}</span>
                        </div>
                        <div class="flex justify-between text-xs text-emerald-600">
                            <span>Already Paid</span>
                            <span>{{ $bill->formattedPaidAmount() }}</span>
                        </div>
                        <p class="text-xs text-gray-400 uppercase font-semibold pt-2">Remaining Balance</p>
                        <p class="text-2xl font-bold text-primary-700 mt-0.5">{{ $bill->formattedRemainingAmount() }}</p>
                    </div>
                </div>
            </x-card>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const method = document.getElementById('payment_method');
            const bankFields = document.getElementById('bank-transfer-fields');
            const proofInput = document.getElementById('proof');
            if (!method || !bankFields) return;
            const sync = () => {
                const isBank = method.value === 'bank_transfer';
                bankFields.classList.toggle('hidden', !isBank);
                if (proofInput) proofInput.required = isBank;
            };
            method.addEventListener('change', sync);
            sync();
        });
    </script>
</x-layouts.app>
