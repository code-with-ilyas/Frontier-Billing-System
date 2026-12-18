<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerLedgerService;
use Illuminate\Http\Request;

class CustomerKhataController extends Controller
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }

    /**
     * Customer khata: headline figures + chronological ledger with
     * running balance. An optional date range filters the rows shown;
     * running balances stay true to the full ledger, with a
     * "Pichla balance" carry-forward row when the range starts
     * mid-ledger.
     */
    public function show(Request $request, Customer $customer)
    {
        $request->validate([
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        $customer->load('vehicles');
        $summary = $this->ledger->summary($customer);
        $allocations = $this->ledger->allocations($customer);
        $entries = $this->ledger->ledger($customer);

        $carryBalance = null;
        if ($request->filled('from_date') || $request->filled('to_date')) {
            $filtered = [];
            foreach ($entries as $entry) {
                $date = $entry['date']->format('Y-m-d');
                if ($request->filled('from_date') && $date < $request->from_date) {
                    $carryBalance = $entry['balance'];
                    continue;
                }
                if ($request->filled('to_date') && $date > $request->to_date) {
                    continue;
                }
                $filtered[] = $entry;
            }
            $entries = $filtered;
        }

        return view('customers.khata', compact('customer', 'summary', 'allocations', 'entries', 'carryBalance'));
    }

    /**
     * Clean printable khata statement (full ledger, no filters).
     */
    public function print(Customer $customer)
    {
        $customer->load('vehicles');
        $summary = $this->ledger->summary($customer);
        $entries = $this->ledger->ledger($customer);

        return view('customers.khata-print', compact('customer', 'summary', 'entries'));
    }
}
