<x-master>
    @php
        $company = \App\Models\CompanySetting::current();
    @endphp
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            color: #000;
        }

        .bill-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            color: #000;
        }

        .company-header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .company-header h1 {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
            letter-spacing: 2px;
        }

        .items-table,
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .items-table th,
        .summary-table th {
            background-color: #f39c12;
            color: #000;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-weight: bold;
        }

        .items-table td,
        .summary-table td {
            border: 1px solid #ddd;
            padding: 8px;
        }

        .total-row {
            font-weight: bold;
            background-color: #f8f9fa;
            color: #000;
        }

        @media print {
            body * {
                visibility: hidden !important;
            }

            #printable-area,
            #printable-area * {
                visibility: visible !important;
            }

            #printable-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                margin: 0;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>

    <div class="container py-4 no-print">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold text-dark mb-0">Bill {{ $bill->bill_no }}</h4>
            <div class="d-flex gap-2">
                <a href="{{ route('saved.bills') }}" class="btn btn-outline-secondary">Saved Bills</a>
                @if($bill->customer_id)
                    <a href="{{ route('customers.khata', $bill->customer_id) }}" class="btn btn-outline-primary">Ledger</a>
                    <a href="{{ route('payments.create', ['customer_id' => $bill->customer_id]) }}" class="btn btn-success">Receive Payment</a>
                @endif
                <a href="{{ route('sales.create') }}" class="btn btn-outline-primary">Add Sale</a>
                <a href="{{ route('bills.show', [$bill, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn btn-primary">
                    <i class="fas fa-print me-1"></i> Print
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
        @endif
    </div>

    <div id="printable-area">
        <div class="bill-container">
            <div class="company-header d-flex justify-content-between align-items-center">
                <div>
                    <h1 style="font-family: 'Orbitron', sans-serif; font-weight:900;">{{ $company->business_name }}</h1>
                    @include('partials.print-company-contact')
                </div>
                <div class="text-end">
                    <img id="print-logo" src="{{ asset('admin_assets/img/pso.png') }}" alt="PSO Logo" style="height:60px;">
                </div>
            </div>

            <div class="mb-3 border p-3 rounded">
                <div class="row mb-2">
                    <div class="col-md-6">
                        <strong>Customer:</strong> {{ $bill->customer_name ?: $bill->customer?->customer_name }}
                    </div>
                    <div class="col-md-6 text-end">
                        <strong>Vehicle Number:</strong> {{ $bill->vehicle_number ?? '-' }}
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-6">
                        <strong>Bill Date:</strong> {{ $bill->bill_date }}
                    </div>
                    <div class="col-md-6 text-end">
                        <strong>Print Date:</strong> {{ now()->format('d/m/Y') }}
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12 text-center">
                        <strong>Bill No:</strong> {{ $bill->bill_no }}
                    </div>
                </div>
            </div>

            <h4 style="display:inline-block; background-color:#f39c12; color:#000; padding:5px 12px; font-weight:bold;">SALE DETAIL</h4>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>S.NO</th>
                        <th>Product Name</th>
                        <th>Head</th>
                        <th>Date</th>
                        <th>Vehicle Number</th>
                        <th>Quantity</th>
                        <th>Rate</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bill->sales as $sale)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $sale->product->product_name ?? 'N/A' }}</td>
                            <td>{{ $sale->head->head_name ?? 'N/A' }}</td>
                            <td>{{ $sale->issue_date }}</td>
                            <td>{{ $sale->display_vehicle_number ?? '-' }}</td>
                            <td>{{ $sale->quantity }}</td>
                            <td>{{ number_format($sale->rate, 2) }}</td>
                            <td>{{ number_format($sale->quantity * $sale->rate, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="7" style="text-align:right;">Grand Total</td>
                        <td>Rs {{ number_format($bill->total_amount, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <h4 style="display:inline-block; background-color:#f39c12; color:#000; padding:5px 12px; font-weight:bold;">PRODUCT SUMMARY</h4>
            <table class="summary-table mt-3">
                <thead>
                    <tr>
                        <th>S.NO</th>
                        <th>Product Name</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bill->sales->groupBy('product_id') as $productId => $lines)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $lines->first()->product->product_name ?? 'N/A' }}</td>
                            <td>{{ $lines->sum('quantity') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($baqaya)
                @include('bills.partials.baqaya-block', ['baqaya' => $baqaya, 'isRange' => false])
            @endif

            <br><br>
            <div class="row mt-4">
                <div class="col-md-6">
                    <p><strong>Customer Signature</strong> ....................................</p>
                </div>
                <div class="col-md-6 text-end">
                    <p><strong>Authorized Signature</strong> ....................................</p>
                </div>
            </div>
            @include('partials.print-company-footer')
        </div>
    </div>

    @include('partials.print-autoclose', ['autoPrint' => request()->boolean('print')])
</x-master>
