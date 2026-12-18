<x-master>
    <style>
        body {
            background: linear-gradient(135deg, #fff9c4, #ffecb3);
        }

        .card-custom {
            background: linear-gradient(145deg, #fff8dc, #ffe082);
            border-radius: 1rem;
            border: 2px solid #b38b00;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            padding: 1.5rem;
        }

        .table th {
            background-color: #f9e79f;
            color: #5a4d00;
            font-weight: 700;
        }

        .table td {
            vertical-align: middle;
            font-weight: 500;
            color: #000;
        }

        .btn-gold {
            background: linear-gradient(135deg, #ffc107, #ffdb58);
            color: #000;
            font-weight: 600;
            border: none;
            border-radius: 8px;
        }
    </style>

    <div class="container mt-5">
        <div class="card-custom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold text-dark mb-0">🚗 Vehicle Details</h4>
                <div class="d-flex gap-2">
                    <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary">Back to List</a>
                    @if(auth()->user()->isAdmin())
                    <a href="{{ route('vehicles.edit', $vehicle->id) }}" class="btn btn-gold">Edit</a>
                    @endif
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr><th>Vehicle Number</th><td>{{ $vehicle->vehicle_number }}</td></tr>
                        <tr><th>Customer</th><td>{{ $vehicle->customer?->customer_name ?? $vehicle->customer_name ?? '-' }}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-bordered">
                        <tr><th>Added On</th><td>{{ $vehicle->created_at?->format('d/m/Y') }}</td></tr>
                        <tr><th>Total Sales Lines</th><td>{{ $vehicle->sales()->count() }}</td></tr>
                    </table>
                </div>
            </div>

            <h5 class="fw-bold text-dark mt-4">Recent Sales</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Bill No</th>
                            <th>Customer</th>
                            <th>Product</th>
                            <th>Date</th>
                            <th>Qty</th>
                            <th>Rate</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentSales as $sale)
                            <tr>
                                <td>
                                    @if($sale->bill)
                                        <a href="{{ route('bills.show', $sale->bill) }}">{{ $sale->bill->bill_no }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $sale->display_customer_name }}</td>
                                <td>{{ $sale->product->product_name ?? 'N/A' }}</td>
                                <td>{{ $sale->issue_date }}</td>
                                <td>{{ $sale->quantity }}</td>
                                <td>{{ number_format($sale->rate, 2) }}</td>
                                <td>{{ number_format($sale->quantity * $sale->rate, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No sales for this vehicle yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-master>
