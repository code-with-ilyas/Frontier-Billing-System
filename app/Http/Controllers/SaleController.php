<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Head;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Services\CustomerLedgerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $query = Sale::with(['bill', 'customer', 'head', 'product', 'vehicle'])->latest();

        // Column-specific filters
        $columns = ['customer_name', 'bill_month', 'bill_year', 'entry_date', 'issue_date'];

        foreach ($columns as $col) {
            if ($request->filled($col)) {
                $query->where($col, 'like', "%{$request->$col}%");
            }
        }

        // Global search (server-side, across all pages)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%$search%")
                    ->orWhere('vehicle_number', 'like', "%$search%")
                    ->orWhere('bill_month', 'like', "%$search%")
                    ->orWhere('bill_year', 'like', "%$search%")
                    ->orWhere('entry_date', 'like', "%$search%")
                    ->orWhere('issue_date', 'like', "%$search%")
                    ->orWhereHas('bill', function ($q) use ($search) {
                        $q->where('bill_no', 'like', "%$search%");
                    })
                    ->orWhereHas('customer', function ($q) use ($search) {
                        $q->where('customer_name', 'like', "%$search%");
                    })
                    ->orWhereHas('head', function ($q) use ($search) {
                        $q->where('head_name', 'like', "%$search%");
                    })
                    ->orWhereHas('product', function ($q) use ($search) {
                        $q->where('product_name', 'like', "%$search%");
                    });
            });
        }

        $sales = $query->paginate(15)->withQueryString();

        if ($request->ajax()) {
            $data = [];
            foreach ($sales as $sale) {
                $data[] = [
                    'id' => $sale->id,
                    'bill_no' => $sale->bill?->bill_no ?? '-',
                    'entry_date' => $sale->entry_date ?? '-',
                    'bill_month' => $sale->bill_month ?? '-',
                    'bill_year' => $sale->bill_year ?? '-',
                    'issue_date' => $sale->issue_date ?? '-',
                    'customer_name' => $sale->display_customer_name,
                    'vehicle_number' => $sale->display_vehicle_number ?? '-',
                    'head' => $sale->head?->head_name ?? '-',
                    'product' => $sale->product?->product_name ?? '-',
                    'quantity' => $sale->quantity ?? 0,
                    'rate' => number_format($sale->rate, 2),
                    'total_amount' => number_format($sale->total_amount ?? ($sale->quantity * $sale->rate), 2),
                ];
            }

            return response()->json([
                'sales' => $data,
                'pagination' => [
                    'total' => $sales->total(),
                    'current_page' => $sales->currentPage(),
                    'last_page' => $sales->lastPage(),
                ],
            ]);
        }

        return view('sales.index', compact('sales'));
    }

    // Show form for creating a new sale
    public function create()
    {
        $heads = Head::orderBy('head_name')->get();
        // Customers come from the Customers module — a customer does
        // not need a vehicle to be billed.
        $customers = Customer::orderBy('customer_name')->get();
        $products = Product::orderBy('product_name')->get();
        $vehicles = Vehicle::orderBy('vehicle_number')->get();

        // One-time form token: resubmitting the same form (double
        // click / refresh repost) must not create duplicate lines.
        $formToken = (string) Str::uuid();
        $tokens = session('sale_form_tokens', []);
        $tokens[] = $formToken;
        session(['sale_form_tokens' => array_slice($tokens, -5)]);

        return view('sales.create', compact('heads', 'customers', 'products', 'vehicles', 'formToken'));
    }

    // AJAX: fetch products per head
    public function headProducts($headId)
    {
        $products = Product::where('head_id', $headId)
            ->get(['id', 'product_name', 'price']);

        return response()->json($products);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'form_token' => 'required|string',
            'entry_date' => 'required|date_format:d/m/Y',
            'bill_month' => 'required|string|max:20',
            'bill_year' => 'required|integer|min:2000|max:2100',
            'sale_items' => 'required|array|min:1',
            'sale_items.*.issue_date' => 'required|date_format:d/m/Y',
            'sale_items.*.customer_id' => 'nullable|integer|exists:customers,id',
            'sale_items.*.customer_name' => 'nullable|string|max:255',
            'sale_items.*.vehicle_id' => 'nullable|integer|exists:vehicles,id',
            'sale_items.*.vehicle_number' => 'nullable|string|max:255',
            'sale_items.*.head_id' => 'required|exists:heads,id',
            'sale_items.*.product_id' => 'required|exists:products,id',
            'sale_items.*.quantity' => 'required|integer|min:1',
            'sale_items.*.rate' => 'required|numeric|min:0',
        ]);

        // Resolve customers / vehicles / products and enforce bill
        // integrity (product belongs to head, vehicle belongs to
        // customer, one customer + vehicle + date per bill).
        $errors = [];
        $prepared = [];

        foreach ($validated['sale_items'] as $index => $item) {
            $customer = $this->resolveCustomer($item);

            if (! $customer) {
                $errors["sale_items.{$index}.customer_id"] = 'Please select a customer.';
                continue;
            }

            $product = Product::find($item['product_id']);

            if ($product && (int) $product->head_id !== (int) $item['head_id']) {
                $errors["sale_items.{$index}.product_id"] = 'The selected product does not belong to this head.';
            }

            [$vehicle, $vehicleNumber] = $this->resolveVehicle($item, $customer, $errors, "sale_items.{$index}");

            $prepared[] = [
                'customer' => $customer,
                'vehicle' => $vehicle,
                'vehicle_number' => $vehicleNumber,
                'issue_date' => Carbon::createFromFormat('d/m/Y', $item['issue_date'])->format('Y-m-d'),
                'head_id' => (int) $item['head_id'],
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'rate' => round((float) $item['rate'], 2),
            ];
        }

        if ($prepared !== []) {
            if (collect($prepared)->pluck('customer.id')->unique()->count() > 1) {
                $errors['sale_items'] = 'Only one customer is allowed per bill.';
            }

            if (collect($prepared)->map(fn ($row) => $row['vehicle']?->id ?? $this->normalize($row['vehicle_number']))->unique()->count() > 1) {
                $errors['sale_items'] = 'Only one vehicle is allowed per bill.';
            }

            if (collect($prepared)->pluck('issue_date')->unique()->count() > 1) {
                $errors['sale_items'] = 'Only one issue date is allowed per bill.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Double-submit guard: a token that already produced a bill
        // returns that bill instead of creating duplicates.
        $token = $validated['form_token'];
        $usedTokens = session('used_sale_form_tokens', []);

        if (isset($usedTokens[$token])) {
            $existingBill = Bill::find($usedTokens[$token]);

            if ($existingBill) {
                return redirect()->route('bills.show', $existingBill)
                    ->with('success', "This bill was already saved: {$existingBill->bill_no}");
            }
        }

        if (! in_array($token, session('sale_form_tokens', []), true)) {
            throw ValidationException::withMessages([
                'form_token' => 'This form has expired. Please refresh the page and try again.',
            ]);
        }

        $entryDate = Carbon::createFromFormat('d/m/Y', $validated['entry_date'])->format('Y-m-d');
        $first = $prepared[0];
        $total = round(collect($prepared)->sum(fn ($row) => $row['quantity'] * $row['rate']), 2);

        $bill = DB::transaction(function () use ($prepared, $first, $entryDate, $total, $validated) {
            $bill = Bill::create([
                'bill_no' => 'TMP-'.Str::uuid(),
                'customer_id' => $first['customer']->id,
                'customer_name' => $first['customer']->customer_name,
                'vehicle_number' => $first['vehicle_number'],
                'bill_date' => $first['issue_date'],
                'total_amount' => $total,
                'created_by' => auth()->id(),
            ]);

            $bill->update(['bill_no' => Bill::formatBillNo($bill->id)]);

            foreach ($prepared as $row) {
                Sale::create([
                    'bill_id' => $bill->id,
                    'entry_date' => $entryDate,
                    'bill_month' => $validated['bill_month'],
                    'bill_year' => (string) $validated['bill_year'],
                    'issue_date' => $row['issue_date'],
                    'customer_id' => $row['customer']->id,
                    'customer_name' => $row['customer']->customer_name,
                    'head_id' => $row['head_id'],
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                    'rate' => $row['rate'],
                    'vehicle_id' => $row['vehicle']?->id,
                    'vehicle_number' => $row['vehicle_number'],
                ]);

                $this->linkVehicleToCustomerIfLegacy($row['vehicle'], $row['customer']);
            }

            return $bill->fresh();
        });

        $usedTokens[$token] = $bill->id;
        session([
            'used_sale_form_tokens' => array_slice($usedTokens, -10, null, true),
            'sale_form_tokens' => array_values(array_diff(session('sale_form_tokens', []), [$token])),
        ]);

        return redirect()->route('bills.show', $bill)
            ->with('success', "Bill {$bill->bill_no} saved successfully.");
    }

    public function edit($id)
    {
        $sale = Sale::with(['bill', 'customer', 'vehicle'])->findOrFail($id);
        $heads = Head::orderBy('head_name')->get();
        $customers = Customer::orderBy('customer_name')->get();
        $products = Product::orderBy('product_name')->get();
        $vehicles = Vehicle::orderBy('vehicle_number')->get();

        return view('sales.edit', compact('sale', 'heads', 'customers', 'products', 'vehicles'));
    }

    // Show single sale
    public function show(Sale $sale)
    {
        $sale->load(['bill', 'customer', 'head', 'product', 'vehicle']);

        return view('sales.show', compact('sale'));
    }

    public function update(Request $request, Sale $sale)
    {
        $validated = $request->validate([
            'entry_date' => 'required|date_format:d/m/Y',
            'bill_month' => 'required|string|max:20',
            'bill_year' => 'required|integer|min:2000|max:2100',
            'issue_date' => 'required|date_format:d/m/Y',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'vehicle_id' => 'nullable|integer|exists:vehicles,id',
            'vehicle_number' => 'nullable|string|max:255',
            'head_id' => 'required|exists:heads,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'rate' => 'required|numeric|min:0',
        ]);

        $errors = [];
        $customer = $this->resolveCustomer($validated);

        if (! $customer) {
            $errors['customer_id'] = 'Please select a customer.';
        }

        $product = Product::find($validated['product_id']);

        if ($product && (int) $product->head_id !== (int) $validated['head_id']) {
            $errors['product_id'] = 'The selected product does not belong to this head.';
        }

        [$vehicle, $vehicleNumber] = $customer
            ? $this->resolveVehicle($validated, $customer, $errors, '')
            : [null, null];

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $entryDate = Carbon::createFromFormat('d/m/Y', $validated['entry_date'])->format('Y-m-d');
        $issueDate = Carbon::createFromFormat('d/m/Y', $validated['issue_date'])->format('Y-m-d');

        DB::transaction(function () use ($sale, $validated, $customer, $vehicle, $vehicleNumber, $entryDate, $issueDate) {
            $oldBill = $sale->bill;

            $sale->update([
                'entry_date' => $entryDate,
                'bill_month' => $validated['bill_month'],
                'bill_year' => (string) $validated['bill_year'],
                'issue_date' => $issueDate,
                'customer_id' => $customer->id,
                'customer_name' => $customer->customer_name,
                'head_id' => (int) $validated['head_id'],
                'product_id' => (int) $validated['product_id'],
                'quantity' => (int) $validated['quantity'],
                'rate' => round((float) $validated['rate'], 2),
                'vehicle_id' => $vehicle?->id,
                'vehicle_number' => $vehicleNumber,
            ]);

            $this->linkVehicleToCustomerIfLegacy($vehicle, $customer);
            $this->syncBillAfterSaleUpdate($sale->fresh(), $oldBill);
        });

        return redirect()->route('sales.index')->with('success', 'Sale updated successfully.');
    }

    // Delete sale
    public function destroy(Sale $sale)
    {
        DB::transaction(function () use ($sale) {
            $bill = $sale->bill;
            $sale->delete();

            if ($bill) {
                if ($bill->sales()->count() === 0) {
                    $bill->delete();
                } else {
                    $bill->recalculateTotal();
                }
            }
        });

        return redirect()->route('sales.index')->with('success', 'Sale deleted successfully.');
    }

    public function report(Request $request)
    {
        $this->validateDateRange($request);

        $request->validate([
            'customer_id' => 'nullable|integer|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'vehicle_number' => 'nullable|string|max:255',
            'head_id' => 'nullable|integer|exists:heads,id',
        ]);

        [$query, $hasFilters] = $this->reportQuery($request);

        $sales = $hasFilters
            ? $query->orderBy('issue_date', 'desc')->orderBy('id', 'desc')->get()
            : collect([]);
        $totalSales = $sales->sum(fn ($s) => $s->quantity * $s->rate);

        $customers = Customer::orderBy('customer_name')->get();
        $heads = Head::orderBy('head_name')->get();
        $vehicles = $request->filled('customer_id')
            ? Vehicle::where('customer_id', $request->customer_id)->orderBy('vehicle_number')->get()
            : Vehicle::orderBy('vehicle_number')->get();

        [$bill, $billNo] = $this->storedBillFor($sales);

        // Baqaya block for the printed monthly bill, from the
        // customer khata. Single stored bill → that bill's figures;
        // multi-bill period → range figures that foot against the
        // ledger (previous + period − jama in range = balance at end).
        $baqaya = null;
        $baqayaIsRange = false;
        $reportCustomer = $this->resolveReportCustomer($request, $sales);
        if ($reportCustomer) {
            if ($bill && $bill->customer_id === $reportCustomer->id) {
                $baqaya = app(CustomerLedgerService::class)->billPrintFigures($bill);
            } elseif (! $request->filled('vehicle_number')) {
                // Range figures cover ALL of the customer's bills in
                // the period, so they only match the printed total
                // when no vehicle filter narrows the sales subset.
                $baqaya = app(CustomerLedgerService::class)->rangeFigures(
                    $reportCustomer,
                    $request->input('from_date'),
                    $request->input('to_date')
                );
                $baqayaIsRange = true;
            }
        }

        return view('sales.report', compact('sales', 'totalSales', 'customers', 'heads', 'vehicles', 'bill', 'billNo', 'baqaya', 'baqayaIsRange', 'reportCustomer'));
    }

    /**
     * Shared filter query for the customer-bill report + its CSV
     * export, so both always show exactly the same rows.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Builder, 1: bool}
     */
    private function reportQuery(Request $request): array
    {
        $query = Sale::with(['bill', 'customer', 'head', 'product', 'vehicle']);
        $hasFilters = false;

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
            $hasFilters = true;
        } elseif ($request->filled('customer_name')) {
            $name = $request->customer_name;
            $query->where(function ($q) use ($name) {
                $q->where('customer_name', $name)
                    ->orWhereHas('customer', fn ($sub) => $sub->where('customer_name', $name));
            });
            $hasFilters = true;
        }

        if ($request->filled('vehicle_number')) {
            $number = $request->vehicle_number;
            $query->where(function ($q) use ($number) {
                $q->where('vehicle_number', $number)
                    ->orWhereHas('vehicle', fn ($sub) => $sub->where('vehicle_number', $number));
            });
            $hasFilters = true;
        }

        if ($request->filled('head_id')) {
            $query->where('head_id', $request->head_id);
            $hasFilters = true;
        }

        if ($request->filled('from_date')) {
            $query->whereDate('issue_date', '>=', $request->from_date);
            $hasFilters = true;
        }

        if ($request->filled('to_date')) {
            $query->whereDate('issue_date', '<=', $request->to_date);
            $hasFilters = true;
        }

        return [$query, $hasFilters];
    }

    /** CSV export of the customer-bill report under current filters. */
    public function reportExport(Request $request)
    {
        $this->validateDateRange($request);

        $request->validate([
            'customer_id' => 'nullable|integer|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'vehicle_number' => 'nullable|string|max:255',
            'head_id' => 'nullable|integer|exists:heads,id',
        ]);

        [$query, $hasFilters] = $this->reportQuery($request);
        $sales = $hasFilters
            ? $query->orderBy('issue_date')->orderBy('id')->get()
            : collect([]);

        $filename = 'sales-report-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($sales) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Bill No', 'Customer', 'Vehicle', 'Head', 'Product', 'Qty', 'Rate', 'Amount']);
            $total = 0;
            foreach ($sales as $sale) {
                $amount = $sale->quantity * $sale->rate;
                $total += $amount;
                fputcsv($out, [
                    $sale->issue_date ? \Carbon\Carbon::parse($sale->issue_date)->format('Y-m-d') : '',
                    $sale->bill?->bill_no ?? '',
                    $sale->display_customer_name,
                    $sale->display_vehicle_number ?? '',
                    $sale->head?->head_name ?? '',
                    $sale->product?->product_name ?? '',
                    $sale->quantity,
                    number_format($sale->rate, 2, '.', ''),
                    number_format($amount, 2, '.', ''),
                ]);
            }
            fputcsv($out, ['', '', '', '', '', 'TOTAL', '', '', number_format($total, 2, '.', '')]);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * The customer a monthly-bill report belongs to: the selected
     * customer, or the single customer shared by all filtered sales.
     */
    private function resolveReportCustomer(Request $request, $sales): ?Customer
    {
        if ($request->filled('customer_id')) {
            return Customer::find($request->customer_id);
        }

        $customerIds = $sales->pluck('customer_id')->filter()->unique();

        return $customerIds->count() === 1 ? Customer::find($customerIds->first()) : null;
    }

    // Show reports form
    public function form()
    {
        $customers = Customer::orderBy('customer_name')->get();

        return view('sales.form', compact('customers'));
    }

    // Show report results
    public function view(Request $request)
    {
        $request->validate([
            'customer_id' => 'nullable|integer|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'date' => 'required|date_format:Y-m-d',
        ]);

        $query = Sale::with(['bill', 'customer', 'head', 'product', 'vehicle'])
            ->whereDate('issue_date', $request->date);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        } elseif ($request->filled('customer_name')) {
            $name = $request->customer_name;
            $query->where(function ($q) use ($name) {
                $q->where('customer_name', $name)
                    ->orWhereHas('customer', fn ($sub) => $sub->where('customer_name', $name));
            });
        }

        $sales = $query->orderBy('id')->get();
        $total = $sales->sum(fn ($sale) => $sale->quantity * $sale->rate);
        $customerLabel = $request->filled('customer_id')
            ? Customer::find($request->customer_id)?->customer_name
            : $request->customer_name;

        return view('sales.view', compact('sales', 'total', 'customerLabel'));
    }

    // Vehicle-wise bills
    public function vehicleBills(Request $request)
    {
        $this->validateDateRange($request);

        $request->validate([
            'vehicle_number' => 'nullable|string|max:255',
        ]);

        $vehicles = Vehicle::orderBy('vehicle_number')->get();
        $query = Sale::with(['bill', 'customer', 'product', 'head', 'vehicle']);

        if ($request->filled('vehicle_number')) {
            $number = $request->vehicle_number;
            $query->where(function ($q) use ($number) {
                $q->where('vehicle_number', $number)
                    ->orWhereHas('vehicle', fn ($sub) => $sub->where('vehicle_number', $number));
            });
        }

        // The printed date range must match the included sales:
        // apply from/to on the server, not just in the header.
        if ($request->filled('from_date')) {
            $query->whereDate('issue_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('issue_date', '<=', $request->to_date);
        }

        $sales = $request->filled('vehicle_number')
            ? $query->orderBy('issue_date', 'desc')->orderBy('id', 'desc')->get()
            : collect([]);
        $totalSales = $sales->sum(fn ($sale) => $sale->quantity * $sale->rate);

        [$bill, $billNo] = $this->storedBillFor($sales);

        return view('vehicle_bill', compact('vehicles', 'sales', 'totalSales', 'bill', 'billNo'));
    }

    /**
     * When the filtered sales belong to exactly one stored bill,
     * that bill's number is the report's bill number. When several
     * bills are aggregated (e.g. a monthly statement), each row
     * shows its own stored bill number instead of a made-up one.
     */
    private function storedBillFor($sales): array
    {
        $billIds = $sales->pluck('bill_id')->filter()->unique();

        if ($billIds->count() === 1) {
            $bill = Bill::find($billIds->first());

            return [$bill, $bill?->bill_no ?? '—'];
        }

        return [null, $billIds->count() > 1 ? 'Multiple Bills' : '—'];
    }

    private function validateDateRange(Request $request): void
    {
        $request->validate([
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d',
        ]);

        if ($request->filled('from_date') && $request->filled('to_date') && $request->to_date < $request->from_date) {
            throw ValidationException::withMessages([
                'to_date' => 'The to date cannot be earlier than the from date.',
            ]);
        }
    }

    private function normalize(?string $value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    private function resolveCustomer(array $item): ?Customer
    {
        if (! empty($item['customer_id'])) {
            return Customer::find($item['customer_id']);
        }

        if (! empty($item['customer_name'])) {
            $normalized = $this->normalize($item['customer_name']);

            return Customer::orderBy('id')->get()
                ->first(fn (Customer $customer) => $this->normalize($customer->customer_name) === $normalized);
        }

        return null;
    }

    /**
     * @return array{0: ?Vehicle, 1: ?string} resolved vehicle and the
     *         vehicle-number snapshot to store on the sale/bill.
     */
    private function resolveVehicle(array $item, Customer $customer, array &$errors, string $keyPrefix): array
    {
        $number = $this->normalizeVehicleNumber($item['vehicle_number'] ?? null);
        $vehicle = null;

        if (! empty($item['vehicle_id'])) {
            $vehicle = Vehicle::find($item['vehicle_id']);
        } elseif ($number !== null) {
            $vehicle = Vehicle::orderBy('id')->get()
                ->first(fn (Vehicle $candidate) => $this->normalize($candidate->vehicle_number) === $this->normalize($number));
        }

        if ($vehicle) {
            $belongsToCustomer = $vehicle->customer_id
                ? (int) $vehicle->customer_id === (int) $customer->id
                : $this->normalize($vehicle->customer_name) === $this->normalize($customer->customer_name);

            if (! $belongsToCustomer) {
                $key = $keyPrefix === '' ? 'vehicle_id' : "{$keyPrefix}.vehicle_id";
                $errors[$key] = 'The selected vehicle does not belong to this customer.';
            }

            return [$vehicle, $vehicle->vehicle_number];
        }

        return [null, $number];
    }

    private function normalizeVehicleNumber(?string $number): ?string
    {
        $number = trim((string) $number);

        // Placeholder option texts from the old UI must never be
        // stored as if they were real vehicle numbers.
        $placeholders = ['select vehicle', 'no vehicles found', 'all vehicles', 'loading...', 'error loading vehicles'];

        if ($number === '' || in_array($this->normalize($number), $placeholders, true)) {
            return null;
        }

        return $number;
    }

    private function linkVehicleToCustomerIfLegacy(?Vehicle $vehicle, Customer $customer): void
    {
        if ($vehicle && ! $vehicle->customer_id
            && $this->normalize($vehicle->customer_name) === $this->normalize($customer->customer_name)) {
            $vehicle->update(['customer_id' => $customer->id]);
        }
    }

    private function syncBillAfterSaleUpdate(Sale $sale, ?Bill $oldBill): void
    {
        if (! $oldBill) {
            $bill = Bill::create([
                'bill_no' => 'TMP-'.Str::uuid(),
                'customer_id' => $sale->customer_id,
                'customer_name' => $sale->customer_name,
                'vehicle_number' => $sale->vehicle_number,
                'bill_date' => $sale->issue_date,
                'total_amount' => round((float) $sale->quantity * (float) $sale->rate, 2),
                'created_by' => auth()->id(),
            ]);
            $bill->update(['bill_no' => Bill::formatBillNo($bill->id)]);
            $sale->update(['bill_id' => $bill->id]);

            return;
        }

        $headerChanged = (int) $sale->customer_id !== (int) $oldBill->customer_id
            || $this->normalize($sale->vehicle_number) !== $this->normalize($oldBill->vehicle_number)
            || (string) $sale->issue_date !== (string) $oldBill->bill_date;

        if ($headerChanged && $oldBill->sales()->count() > 1) {
            // The edited line no longer belongs to the old bill:
            // move it to a new bill and keep the old bill intact.
            $bill = Bill::create([
                'bill_no' => 'TMP-'.Str::uuid(),
                'customer_id' => $sale->customer_id,
                'customer_name' => $sale->customer_name,
                'vehicle_number' => $sale->vehicle_number,
                'bill_date' => $sale->issue_date,
                'total_amount' => round((float) $sale->quantity * (float) $sale->rate, 2),
                'created_by' => auth()->id(),
            ]);
            $bill->update(['bill_no' => Bill::formatBillNo($bill->id)]);
            $sale->update(['bill_id' => $bill->id]);
            $oldBill->recalculateTotal();

            return;
        }

        $oldBill->update([
            'customer_id' => $sale->customer_id,
            'customer_name' => $sale->customer_name,
            'vehicle_number' => $sale->vehicle_number,
            'bill_date' => $sale->issue_date,
        ]);
        $oldBill->recalculateTotal();
    }
}
