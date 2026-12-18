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

        $customers = $query->latest()->paginate(15)->withQueryString();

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
            'description' => 'nullable|string|max:2000',
            'starting_date' => 'required|date',
        ]);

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
            'description' => 'nullable|string|max:2000',
            'starting_date' => 'required|date',
        ]);

        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->sales()->exists() || $customer->vehicles()->exists() || $customer->bills()->exists()) {
            return redirect()->route('customers.index')
                ->with('error', 'Is customer ki sales/vehicles/bills maujood hain, is liye ye delete nahi ho sakta.');
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }
}
