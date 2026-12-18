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

        $query = $this->filteredQuery($request);

        $totalBills = (clone $query)->count();
        $totalAmount = (clone $query)->sum('total_amount');

        $bills = $query->paginate(15)->withQueryString();

        return view('saved_bill', compact('bills', 'totalBills', 'totalAmount'));
    }

    /** Shared filter query for the Saved Bills list + CSV export. */
    private function filteredQuery(Request $request)
    {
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

        return $query;
    }

    /** CSV export of Saved Bills under current filters, with FIFO status. */
    public function export(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        $bills = $this->filteredQuery($request)->get();

        // FIFO status per bill from the ledger allocations (per
        // customer, computed once per customer in this export).
        $statusByBill = [];
        foreach ($bills->groupBy('customer_id') as $customerId => $group) {
            $customer = $group->first()->customer;
            if (! $customer) {
                continue;
            }
            foreach ($this->ledger->allocations($customer)['bills'] as $billId => $alloc) {
                $statusByBill[$billId] = $alloc['status'] ?? 'Unpaid';
            }
        }

        $filename = 'saved-bills-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($bills, $statusByBill) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Bill No', 'Date', 'Customer', 'Vehicle', 'Total', 'Status']);
            $total = 0;
            foreach ($bills as $bill) {
                $total += (float) $bill->total_amount;
                fputcsv($out, [
                    $bill->bill_no,
                    $bill->bill_date ? \Carbon\Carbon::parse($bill->bill_date)->format('Y-m-d') : '',
                    $bill->customer?->customer_name ?? $bill->customer_name,
                    $bill->vehicle_number ?? '',
                    number_format((float) $bill->total_amount, 2, '.', ''),
                    $statusByBill[$bill->id] ?? 'Unpaid',
                ]);
            }
            fputcsv($out, ['', '', '', 'TOTAL', number_format($total, 2, '.', ''), '']);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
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
