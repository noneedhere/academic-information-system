<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\BillPayment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PaymentVerificationController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
    ) {}

    /**
     * Display the payment verification queue for Head Admin.
     */
    public function index(Request $request): View
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,verified,rejected'],
            'method' => ['nullable', 'in:bank_transfer,qris,virtual_account'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = BillPayment::with(['bill', 'student.classroom', 'verifier']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('method')) {
            $query->where('method', $request->method);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search): void {
                $q->where('reference_code', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('bill', fn ($bq) => $bq->where('title', 'like', "%{$search}%"));
            });
        }

        $payments = $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $pendingCount = BillPayment::where('status', PaymentStatus::Pending->value)->count();

        return view('admin.payments.index', compact('payments', 'pendingCount'));
    }

    /**
     * Verify or reject a pending payment proof.
     */
    public function review(Request $request, BillPayment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:verify,reject'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['decision'] === 'verify') {
            $this->paymentService->verifyPayment($payment, Auth::user(), $validated['admin_notes'] ?? null);

            return back()->with('success', "Payment {$payment->reference_code} verified and bill marked as Paid.");
        }

        $this->paymentService->rejectPayment($payment, Auth::user(), $validated['admin_notes'] ?? null);

        return back()->with('success', "Payment {$payment->reference_code} rejected.");
    }
}
