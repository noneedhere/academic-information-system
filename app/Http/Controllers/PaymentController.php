<?php

namespace App\Http\Controllers;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
    ) {}

    /**
     * Show payment checkout / bank transfer upload page for an unpaid bill.
     */
    public function create(Bill $bill): View
    {
        $this->authorizeBillAccess($bill);
        abort_if($bill->status === BillStatus::Paid, 404);

        $bill->load(['student.classroom', 'latestPayment']);

        return view('payments.create', compact('bill'));
    }

    /**
     * Process an online payment or bank transfer proof upload.
     */
    public function store(Request $request, Bill $bill): RedirectResponse
    {
        $this->authorizeBillAccess($bill);

        $validated = $request->validate([
            'method' => ['required', 'in:qris,virtual_account,bank_transfer'],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'proof' => ['required_if:method,bank_transfer', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'proof.required_if' => 'Please upload your bank transfer proof image or PDF.',
        ]);

        $payAmount = isset($validated['amount']) ? (float) $validated['amount'] : null;

        $user = Auth::user();
        $redirectRoute = $user->isParent()
            ? route('parent.children.bills', $bill->student_id)
            : route('bills.index');

        if ($validated['method'] === 'bank_transfer') {
            $payment = $this->paymentService->submitTransferProof(
                $user,
                $bill,
                $request->file('proof'),
                $validated['notes'] ?? null,
                $payAmount,
            );

            return redirect($redirectRoute)
                ->with('success', "Payment proof submitted (Ref: {$payment->reference_code}). Awaiting Head Admin verification.");
        }

        $payment = $this->paymentService->payViaInstantGateway($user, $bill, $validated['method'], $payAmount);
        $bill->refresh();

        $msg = $bill->status === BillStatus::Paid
            ? "Instant payment successful (Ref: {$payment->reference_code})! Your official PDF receipt is ready."
            : "Installment of {$payment->formattedAmount()} settled (Ref: {$payment->reference_code}). Remaining balance: {$bill->formattedRemainingAmount()}.";

        return redirect($redirectRoute)->with('success', $msg);
    }

    /**
     * Download the official PDF receipt for a paid bill.
     */
    public function downloadReceipt(Bill $bill): Response
    {
        $this->authorizeBillAccess($bill, allowAdmin: true);

        return $this->paymentService->downloadReceiptPdf($bill);
    }

    /**
     * Verify the authenticated user owns this bill (student, linked parent, or optionally head admin).
     */
    private function authorizeBillAccess(Bill $bill, bool $allowAdmin = false): void
    {
        $user = Auth::user();

        if ($allowAdmin && $user->isAdmin()) {
            return;
        }

        if ($user->isStudent() && $bill->student_id === $user->id) {
            return;
        }

        if ($user->isParent() && $user->children()->where('users.id', $bill->student_id)->exists()) {
            return;
        }

        abort(403, 'You are not authorized to access this bill.');
    }
}
