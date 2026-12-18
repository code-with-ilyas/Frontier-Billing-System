<x-master>
    <div class="dash-welcome">
        <h2><i class="fas fa-gauge-high me-2"></i>Welcome to Billing Software</h2>
        <p>Smart Billing Solutions — record daily sales, generate monthly bills and print professional reports from one place.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-value">Rs {{ number_format($todaySaleTotal, 2) }}</div>
                <div class="stat-label">Aaj ki Sale</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-value">{{ $todayBillsCount }}</div>
                <div class="stat-label">Aaj ke Bills</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-value">{{ $customersCount }}</div>
                <div class="stat-label">Kul Customers</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-value">Rs {{ number_format($monthSaleTotal, 2) }}</div>
                <div class="stat-label">Is Mahine ki Sale</div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center rounded-top py-2">
            <h5 class="mb-0 fw-bold">Recent Bills</h5>
            <a href="{{ route('saved.bills') }}" class="btn btn-light btn-sm fw-bold">All Saved Bills</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Bill No</th>
                            <th>Customer</th>
                            <th>Vehicle</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentBills as $bill)
                            <tr>
                                <td>{{ $bill->bill_no }}</td>
                                <td>{{ $bill->customer_name ?: $bill->customer?->customer_name }}</td>
                                <td>{{ $bill->vehicle_number ?? '-' }}</td>
                                <td>{{ $bill->bill_date }}</td>
                                <td>Rs {{ number_format($bill->total_amount, 2) }}</td>
                                <td class="text-center">
                                    <a href="{{ route('bills.show', $bill) }}" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted fw-bold">Abhi tak koi bill nahi bana.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('sales.create') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-cart-plus"></i></div>
                <h5>New Sale Entry</h5>
                <p>Add today's sale against customer, vehicle and product.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('customers.index') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-users"></i></div>
                <h5>Customers</h5>
                <p>View and manage your customer list.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('sales.report') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-file-invoice"></i></div>
                <h5>Generate Customer Bill</h5>
                <p>Prepare and print monthly customer bills.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('vehicle.bills') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-truck"></i></div>
                <h5>Vehicle Bills</h5>
                <p>Generate bills by vehicle name and date range.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('products.index') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-boxes-stacked"></i></div>
                <h5>Products</h5>
                <p>Manage products, heads, units and prices.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('sales.index') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-receipt"></i></div>
                <h5>Sales List</h5>
                <p>Review, edit and manage recorded sales.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('saved.bills') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-clock-rotate-left"></i></div>
                <h5>Saved Bills</h5>
                <p>Open generated bill history for reprints.</p>
            </a>
        </div>
        <div class="col-md-6 col-xl-3">
            <a href="{{ route('heads.report') }}" class="quick-card">
                <div class="qc-icon"><i class="fas fa-chart-column"></i></div>
                <h5>Reports</h5>
                <p>Heads &amp; products reports and daily bill reports.</p>
            </a>
        </div>
    </div>
</x-master>
