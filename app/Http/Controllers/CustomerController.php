<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query();

        // Server-side search by name or ID (across all pages)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $customers = $query
            ->withSum('bills', 'total_amount')
            ->withSum('payments', 'amount')
            ->latest()->paginate(15)->withQueryString();

        // Baqaya per customer from aggregates (no N+1):
        // opening_balance + bills − payments. Negative = advance.
        $customers->getCollection()->each(function (Customer $customer) {
            $customer->baqaya_amount = round(
                (float) $customer->opening_balance
                + (float) ($customer->bills_sum_total_amount ?? 0)
                - (float) ($customer->payments_sum_amount ?? 0),
                2
            );
        });

        if ($request->ajax()) {
            return response()->json([
                'customers' => $customers->items(),
                'pagination' => $customers->links('pagination::bootstrap-5')->render(),
            ]);
        }

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:2000',
            'starting_date' => 'required|date',
            'opening_balance' => 'nullable|numeric|min:0|max:9999999999.99',
        ]);

        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        // Opening balance is an admin-only figure; operators creating a
        // customer always start from zero.
        if (! $request->user()->isAdmin()) {
            $validated['opening_balance'] = 0;
        }

        Customer::create($validated);

        return redirect()->route('customers.create')
            ->with('success', 'Customer added successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['vehicles', 'bills' => fn ($q) => $q->latest('bill_date')->latest('id')->take(8)]);

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:2000',
            'starting_date' => 'required|date',
            'opening_balance' => 'nullable|numeric|min:0|max:9999999999.99',
        ]);

        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->sales()->exists() || $customer->vehicles()->exists() || $customer->bills()->exists() || $customer->payments()->exists()) {
            return redirect()->route('customers.index')
                ->with('error', 'This customer has sales/vehicles/bills/payments and cannot be deleted.');
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }
}
