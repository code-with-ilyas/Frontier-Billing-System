<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Services\CustomerLedgerService;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }
    /**
     * Saved Bills — server-side list of every bill stored in the
     * bills table (previously these lived only in browser
     * localStorage and vanished when browser data was cleared).
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        $query = Bill::with(['customer', 'creator'])->latest('bill_date')->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bill_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('vehicle_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($sub) use ($search) {
                        $sub->where('customer_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('bill_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('bill_date', '<=', $request->to_date);
        }

        $totalBills = (clone $query)->count();
        $totalAmount = (clone $query)->sum('total_amount');

        $bills = $query->paginate(15)->withQueryString();

        return view('saved_bill', compact('bills', 'totalBills', 'totalAmount'));
    }

    /**
     * View / reprint a single bill. The bill number always comes
     * from the stored bill row, so reprints keep the same number.
     */
    public function show(Bill $bill)
    {
        $bill->load(['customer', 'creator', 'sales.head', 'sales.product', 'sales.vehicle']);

        // Baqaya block figures from the customer khata (null for
        // legacy bills without a linked customer).
        $baqaya = $this->ledger->billPrintFigures($bill);

        return view('bills.show', compact('bill', 'baqaya'));
    }
}
