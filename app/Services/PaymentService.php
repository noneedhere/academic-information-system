<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Role;
use App\Models\User;
use App\Notifications\PaymentStatusNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Submit a manual bank transfer proof for Head Admin verification.
     *
     * @throws ValidationException
     */
    public function submitTransferProof(
        User $payer,
        Bill $bill,
        UploadedFile $proof,
        ?string $notes = null,
        ?float $payAmount = null,
    ): BillPayment {
        $this->assertBillPayable($bill);

        $remaining = $bill->remainingAmount();
        $amount = $payAmount !== null ? round($payAmount, 2) : $remaining;
        $this->assertValidInstallmentAmount($amount, $remaining);

        $proofPath = $proof->store('payment-proofs', 'public');
        $reference = $this->generateReferenceCode();

        $payment = BillPayment::create([
            'bill_id' => $bill->id,
            'student_id' => $bill->student_id,
            'reference_code' => $reference,
            'method' => 'bank_transfer',
            'amount' => $amount,
            'status' => PaymentStatus::Pending,
            'proof_path' => $proofPath,
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            'paid_at' => now(),
        ]);

        // Notify Head Admins about the uploaded proof
        $admins = User::whereHas('role', fn ($q) => $q->where('slug', Role::HEAD_ADMIN))->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new PaymentStatusNotification($payment, 'submitted'));
        }

        $this->auditLogService->record(
            'payment.submitted',
            $payment,
            "{$payer->name} uploaded bank transfer proof ({$reference}) for bill '{$bill->title}'.",
            ['reference' => $reference, 'amount' => (string) $amount],
            $payer->id,
        );

        return $payment;
    }

    /**
     * Process an instant online payment (QRIS / Virtual Account sandbox gateway).
     * Supports both full and partial installment payments.
     *
     * @throws ValidationException
     */
    public function payViaInstantGateway(
        User $payer,
        Bill $bill,
        string $method,
        ?float $payAmount = null,
    ): BillPayment {
        $this->assertBillPayable($bill);

        $remaining = $bill->remainingAmount();
        $amount = $payAmount !== null ? round($payAmount, 2) : $remaining;
        $this->assertValidInstallmentAmount($amount, $remaining);

        $reference = $this->generateReferenceCode();

        $payment = DB::transaction(function () use ($bill, $method, $reference, $payer, $amount): BillPayment {
            $payment = BillPayment::create([
                'bill_id' => $bill->id,
                'student_id' => $bill->student_id,
                'reference_code' => $reference,
                'method' => $method,
                'amount' => $amount,
                'status' => PaymentStatus::Verified,
                'notes' => 'Settled automatically via online gateway ('.strtoupper($method).').',
                'paid_at' => now(),
                'verified_at' => now(),
            ]);

            $this->applySettledAmountToBill($bill, $amount, now());

            $this->auditLogService->record(
                'payment.gateway_paid',
                $payment,
                "{$payer->name} completed instant {$payment->methodLabel()} payment ({$reference}) for '{$bill->title}'.",
                [
                    'reference' => $reference,
                    'method' => $method,
                    'receipt_number' => $bill->receipt_number,
                    'amount' => (string) $amount,
                    'bill_status' => $bill->status->value,
                ],
                $payer->id,
            );

            return $payment;
        });

        $payment->load(['bill', 'student']);
        $payment->student?->notify(new PaymentStatusNotification($payment, 'verified'));

        return $payment;
    }

    /**
     * Verify a pending transfer proof and apply its paid amount to the bill.
     *
     * @throws ValidationException
     */
    public function verifyPayment(BillPayment $payment, User $admin, ?string $adminNotes = null): BillPayment
    {
        if (! $payment->isPending()) {
            throw ValidationException::withMessages([
                'decision' => 'Only pending payment submissions can be reviewed.',
            ]);
        }

        $cleanNotes = $adminNotes !== null && trim($adminNotes) !== '' ? trim($adminNotes) : null;

        DB::transaction(function () use ($payment, $admin, $cleanNotes): void {
            $payment->update([
                'status' => PaymentStatus::Verified,
                'verified_by' => $admin->id,
                'admin_notes' => $cleanNotes,
                'verified_at' => now(),
            ]);

            $bill = $payment->bill;
            $this->applySettledAmountToBill($bill, (float) $payment->amount, $payment->paid_at ?? now());

            $this->auditLogService->record(
                'payment.verified',
                $payment,
                "Verified payment {$payment->reference_code} for bill '{$bill->title}' (Status: {$bill->status->label()}).",
                [
                    'reference' => $payment->reference_code,
                    'receipt_number' => $bill->receipt_number,
                    'amount' => (string) $payment->amount,
                    'bill_status' => $bill->status->value,
                ],
                $admin->id,
            );
        });

        $payment->refresh()->load(['bill', 'student']);
        $payment->student?->notify(new PaymentStatusNotification($payment, 'verified'));

        return $payment;
    }

    /**
     * Reject a pending transfer proof so the student can re-submit.
     *
     * @throws ValidationException
     */
    public function rejectPayment(BillPayment $payment, User $admin, ?string $adminNotes = null): BillPayment
    {
        if (! $payment->isPending()) {
            throw ValidationException::withMessages([
                'decision' => 'Only pending payment submissions can be reviewed.',
            ]);
        }

        $cleanNotes = $adminNotes !== null && trim($adminNotes) !== '' ? trim($adminNotes) : null;

        $payment->update([
            'status' => PaymentStatus::Rejected,
            'verified_by' => $admin->id,
            'admin_notes' => $cleanNotes,
            'verified_at' => now(),
        ]);

        $payment->loadMissing(['bill', 'student']);

        $this->auditLogService->record(
            'payment.rejected',
            $payment,
            "Rejected payment {$payment->reference_code} for bill '{$payment->bill?->title}'.",
            [
                'reference' => $payment->reference_code,
                'admin_notes' => $cleanNotes,
            ],
            $admin->id,
        );

        $payment->student?->notify(new PaymentStatusNotification($payment, 'rejected'));

        return $payment;
    }

    /**
     * Render and download the official PDF receipt for a paid bill.
     */
    public function downloadReceiptPdf(Bill $bill): Response
    {
        abort_unless($bill->status === BillStatus::Paid, 404, 'Receipt is only available for paid bills.');

        $receiptNumber = $bill->ensureReceiptNumber();
        $bill->load(['student.classroom.academicYear', 'latestPayment.verifier']);

        $pdf = Pdf::loadView('exports.receipt-pdf', [
            'bill' => $bill,
            'receiptNumber' => $receiptNumber,
            'payment' => $bill->latestPayment,
            'printedAt' => now()->format('d M Y, H:i'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("receipt-{$receiptNumber}.pdf");
    }

    /**
     * Ensure the bill is eligible for a new payment submission.
     *
     * @throws ValidationException
     */
    private function assertBillPayable(Bill $bill): void
    {
        if ($bill->status === BillStatus::Paid) {
            throw ValidationException::withMessages([
                'method' => 'This bill has already been paid.',
            ]);
        }

        $hasPending = $bill->payments()->where('status', PaymentStatus::Pending->value)->exists();
        if ($hasPending) {
            throw ValidationException::withMessages([
                'method' => 'There is already a payment awaiting verification for this bill.',
            ]);
        }
    }

    private function assertValidInstallmentAmount(float $amount, float $remaining): void
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        if ($amount > $remaining) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount cannot exceed the remaining bill balance (Rp '.number_format($remaining, 0, ',', '.').').',
            ]);
        }
    }

    /**
     * Apply a verified payment amount toward a bill's paid balance and transition status cleanly.
     */
    private function applySettledAmountToBill(Bill $bill, float $settledAmount, mixed $paidAt): void
    {
        $newPaidTotal = min((float) $bill->amount, round((float) ($bill->paid_amount ?? 0) + $settledAmount, 2));
        $bill->paid_amount = $newPaidTotal;

        if ($newPaidTotal >= (float) $bill->amount) {
            $bill->status = BillStatus::Paid;
            $bill->paid_at = $paidAt;
            $bill->save();
            $bill->ensureReceiptNumber();
        } else {
            $bill->status = BillStatus::Partial;
            $bill->save();
        }
    }

    private function generateReferenceCode(): string
    {
        return 'PAY-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}
