<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillController extends Controller
{
    /**
     * Display the student's own bills.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Bill::class);

        $request->validate([
            'status' => ['nullable', 'in:paid,partial,unpaid'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $user = Auth::user();

        $query = Bill::where('student_id', $user->id)
            ->with('latestPayment');

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by search (title)
        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->search.'%');
        }

        $bills = $query->latest('due_date')
            ->paginate(15)
            ->withQueryString();

        // Summary stats (partial-payment aware)
        $allStudentBills = Bill::where('student_id', $user->id)->get();
        $totalBills = $allStudentBills->count();
        $unpaidAmount = $allStudentBills->sum(fn (Bill $b) => $b->remainingAmount());
        $paidAmount = $allStudentBills->sum(fn (Bill $b) => (float) ($b->paid_amount ?? 0));

        return view('bills.index', compact('bills', 'totalBills', 'unpaidAmount', 'paidAmount'));
    }
}
