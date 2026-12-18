<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
        ]);

        $query = Vehicle::with('customer')->withCount('sales');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('vehicle_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($sub) => $sub->where('customer_name', 'like', "%{$search}%"));
            });
        }

        $vehicles = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        $customers = Customer::orderBy('customer_name')->get();

        return view('vehicles.create', compact('customers'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedVehicle($request);
        $customer = Customer::findOrFail($validated['customer_id']);

        Vehicle::create([
            'customer_id' => $customer->id,
            'customer_name' => $customer->customer_name,
            'vehicle_number' => trim($validated['vehicle_number']),
        ]);

        return redirect()->route('vehicles.create')->with('success', 'Vehicle added successfully.');
    }

    public function show(Vehicle $vehicle)
    {
        $vehicle->load('customer');
        $recentSales = $vehicle->sales()
            ->with(['bill', 'product'])
            ->latest('issue_date')
            ->latest('id')
            ->take(8)
            ->get();

        // Legacy sales may carry only the vehicle-number snapshot.
        if ($recentSales->isEmpty()) {
            $recentSales = \App\Models\Sale::with(['bill', 'product'])
                ->where('vehicle_number', $vehicle->vehicle_number)
                ->latest('issue_date')
                ->latest('id')
                ->take(8)
                ->get();
        }

        return view('vehicles.show', compact('vehicle', 'recentSales'));
    }

    public function edit(Vehicle $vehicle)
    {
        $customers = Customer::orderBy('customer_name')->get();

        return view('vehicles.edit', compact('vehicle', 'customers'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $this->validatedVehicle($request, $vehicle);
        $customer = Customer::findOrFail($validated['customer_id']);

        $vehicle->update([
            'customer_id' => $customer->id,
            'customer_name' => $customer->customer_name,
            'vehicle_number' => trim($validated['vehicle_number']),
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle)
    {
        // Guard (consistent with customer/product/head guards): a vehicle
        // referenced by sales — by FK or by the legacy number snapshot —
        // cannot be deleted, so bill history stays intact.
        $referenced = $vehicle->sales()->exists()
            || Sale::where('vehicle_number', $vehicle->vehicle_number)->exists();

        if ($referenced) {
            return redirect()->route('vehicles.index')
                ->with('error', 'This vehicle has sales and cannot be deleted.');
        }

        $vehicle->delete();

        return redirect()->route('vehicles.index')->with('success', 'Vehicle deleted successfully.');
    }

    /**
     * Vehicles for a customer. Accepts the customer ID (new UI) and
     * still accepts a customer name (older links). Legacy vehicles
     * that carry only the name snapshot are included by name match.
     */
    public function getVehiclesByCustomer($customer)
    {
        if (is_numeric($customer) && ($model = Customer::find($customer))) {
            $vehicles = Vehicle::where(function ($q) use ($model) {
                $q->where('customer_id', $model->id)
                    ->orWhere(function ($sub) use ($model) {
                        $sub->whereNull('customer_id')
                            ->whereRaw('LOWER(TRIM(customer_name)) = ?', [mb_strtolower(trim($model->customer_name))]);
                    });
            })->orderBy('vehicle_number')->get(['id', 'vehicle_number', 'customer_id']);
        } else {
            $vehicles = Vehicle::where('customer_name', $customer)
                ->orderBy('vehicle_number')
                ->get(['id', 'vehicle_number', 'customer_id']);
        }

        return response()->json($vehicles);
    }

    private function validatedVehicle(Request $request, ?Vehicle $vehicle = null): array
    {
        $unique = 'unique:vehicles,vehicle_number'.($vehicle ? ",{$vehicle->id}" : '');

        return $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'vehicle_number' => "required|string|max:100|{$unique}",
        ]);
    }
}
