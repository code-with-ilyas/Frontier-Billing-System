<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Payment;
use App\Services\CustomerLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }

    /**
     * All payments, searchable by customer / receipt number,
     * filterable by date range, with filtered totals.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        $query = Payment::with(['customer', 'creator'])
            ->latest('payment_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('receipt_no', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($sub) => $sub->where('customer_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        $totalPayments = (clone $query)->count();
        $totalAmount = (clone $query)->sum('amount');

        $payments = $query->paginate(15)->withQueryString();

        return view('payments.index', compact('payments', 'totalPayments', 'totalAmount'));
    }

    public function create(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|integer|exists:customers,id',
        ]);

        return view('payments.create', [
            'customers' => $this->customerOptions(),
            'selectedCustomerId' => $request->integer('customer_id') ?: null,
            'payment' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayment($request);

        $payment = DB::transaction(function () use ($validated) {
            $payment = Payment::create([
                ...$validated,
                'receipt_no' => 'TMP-'.Str::uuid(),
                'created_by' => auth()->id(),
            ]);

            $payment->update(['receipt_no' => Payment::formatReceiptNo($payment->id)]);

            return $payment;
        });

        return redirect()->route('payments.show', $payment)
            ->with('success', "Payment {$payment->receipt_no} received successfully.");
    }

    /**
     * Payment receipt (printable). Shows the customer's baqaya /
     * advance after this payment, straight from the khata.
     */
    public function show(Payment $payment)
    {
        $payment->load(['customer', 'creator']);
        $summary = $this->ledger->summary($payment->customer);

        return view('payments.receipt', compact('payment', 'summary'));
    }

    public function edit(Payment $payment)
    {
        return view('payments.edit', [
            'customers' => $this->customerOptions(),
            'selectedCustomerId' => $payment->customer_id,
            'payment' => $payment,
        ]);
    }

    public function update(Request $request, Payment $payment)
    {
        $validated = $this->validatePayment($request);

        $payment->update($validated);

        return redirect()->route('payments.show', $payment)
            ->with('success', "Payment {$payment->receipt_no} updated — the ledger has been recalculated.");
    }

    public function destroy(Payment $payment)
    {
        $receiptNo = $payment->receipt_no;
        $customerId = $payment->customer_id;

        $payment->delete();

        return redirect()->route('customers.khata', $customerId)
            ->with('success', "Payment {$receiptNo} deleted — the ledger has been recalculated.");
    }

    private function validatePayment(Request $request): array
    {
        return $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'amount' => 'required|numeric|min:0.01|max:9999999999.99',
            'payment_date' => 'required|date_format:Y-m-d',
            'method' => 'required|in:cash,bank,cheque',
            'note' => 'nullable|string|max:500',
        ], [
            'amount.min' => 'Amount must be greater than 0.',
            'amount.required' => 'Amount is required.',
        ]);
    }

    /**
     * Customers for the payment form, each with live khata figures
     * (current baqaya + unpaid bills) so the form can preview the
     * FIFO result before saving. Computed with aggregates — no N+1.
     */
    private function customerOptions(): array
    {
        $customers = Customer::query()
            ->with(['bills', 'payments'])
            ->orderBy('customer_name')
            ->get();

        $unpaidByCustomer = [];
        foreach ($customers as $customer) {
            $allocations = $this->ledger->allocations($customer);
            $unpaid = [];
            foreach ($customer->bills->sortBy(fn ($b) => [$b->bill_date, $b->id]) as $bill) {
                $alloc = $allocations['bills'][$bill->id] ?? null;
                if ($alloc && $alloc['remaining'] > 0) {
                    $unpaid[] = ['no' => $bill->bill_no, 'remaining' => $alloc['remaining']];
                }
            }
            $unpaidByCustomer[$customer->id] = $unpaid;
        }

        return $customers->map(function (Customer $customer) use ($unpaidByCustomer) {
            $baqaya = $this->ledger->baqaya($customer);

            return [
                'id' => $customer->id,
                'name' => $customer->customer_name,
                'baqaya' => $baqaya,
                'unpaid' => $unpaidByCustomer[$customer->id] ?? [],
            ];
        })->all();
    }
}
