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
            text-align: center;
            font-weight: 700;
        }

        .table td {
            vertical-align: middle;
            text-align: center;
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

        .stat-card {
            background: #fff;
            border-radius: 0.75rem;
            border: 1px solid #e5c07b;
            padding: 0.75rem 1rem;
            text-align: center;
        }

        .stat-card .stat-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: #5a4d00;
        }

        .stat-card .stat-label {
            font-size: 0.8rem;
            color: #6b7280;
            font-weight: 600;
        }
    </style>

    <div class="container mt-5">
        <div class="card-custom">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold text-dark mb-0"><i class="fas fa-clock-rotate-left me-2" style="color:#be123c"></i>Saved Bills</h4>
                <a href="{{ route('sales.create') }}" class="btn btn-gold px-3">
                    <i class="fas fa-plus-circle me-1"></i> Add Sale
                </a>
            </div>

            <p class="text-muted">
                Bills are saved on the server — they are never lost when browser data is cleared,
                and every bill keeps the same number on reprint.
            </p>

            @if(session('success'))
                <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger text-center fw-bold shadow-sm">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger shadow-sm">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="GET" action="{{ route('saved.bills') }}" class="row g-2 align-items-end mb-4" data-live-filter data-live-target="#savedBillsResults">
                <div class="col-md-5">
                    <label class="form-label fw-bold">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                           placeholder="Bill No, customer ya vehicle...">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <a href="{{ route('saved.bills.export') }}" data-live-href="{{ route('saved.bills.export') }}" class="btn btn-outline-primary flex-grow-1"><i class="fas fa-file-csv me-1"></i> Export CSV</a>
                    <a href="{{ route('saved.bills') }}" class="btn btn-outline-secondary flex-grow-1">Reset</a>
                </div>
            </form>

            <div id="savedBillsResults">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="stat-card">
                        <div class="stat-value">{{ $totalBills }}</div>
                        <div class="stat-label">Total Bills</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card">
                        <div class="stat-value">Rs {{ number_format($totalAmount, 2) }}</div>
                        <div class="stat-label">Total Amount</div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Bill No</th>
                            <th>Customer</th>
                            <th>Vehicle</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bills as $bill)
                            <tr>
                                <td>{{ $bill->bill_no }}</td>
                                <td>{{ $bill->customer_name ?: $bill->customer?->customer_name }}</td>
                                <td>{{ $bill->vehicle_number ?? '-' }}</td>
                                <td>{{ $bill->bill_date }}</td>
                                <td>Rs {{ number_format($bill->total_amount, 2) }}</td>
                                <td>{{ $bill->creator?->name ?? '-' }}</td>
                                <td>
                                    <a href="{{ route('bills.show', $bill) }}" class="btn btn-sm btn-gold">View</a>
                                    <a href="{{ route('bills.show', [$bill, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Print</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted fw-bold">No bills found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $bills->links('pagination::bootstrap-5') }}
            </div>
            </div>
        </div>
    </div>
</x-master>
