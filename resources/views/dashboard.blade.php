<x-master>
    <div class="dash-header">
        <div>
            <h2>Welcome back, {{ auth()->user()->name ?? 'Admin' }}</h2>
            <p>Here is today's billing overview — sales, bills and top customers at a glance.</p>
        </div>
        <span class="dash-date"><i class="fas fa-calendar-day"></i> {{ now()->format('l, d F Y') }}</span>
    </div>

    @if(session('success'))
        <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-ico"><i class="fas fa-money-bill-wave"></i></div>
                <div class="stat-value">Rs {{ number_format($todaySaleTotal, 2) }}</div>
                <div class="stat-label">Today's Sales</div>
                <div class="stat-sub">Total sales on {{ now()->format('d M Y') }}</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-ico"><i class="fas fa-receipt"></i></div>
                <div class="stat-value">{{ $todayBillsCount }}</div>
                <div class="stat-label">Today's Bills</div>
                <div class="stat-sub">Bills generated today</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-ico"><i class="fas fa-users"></i></div>
                <div class="stat-value">{{ $customersCount }}</div>
                <div class="stat-label">Total Customers</div>
                <div class="stat-sub">Customers registered in the system</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-ico"><i class="fas fa-chart-line"></i></div>
                <div class="stat-value">Rs {{ number_format($monthSaleTotal, 2) }}</div>
                <div class="stat-label">This Month's Sales</div>
                <div class="stat-sub">Total sales in {{ now()->format('F Y') }}</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="{{ route('reports.outstanding') }}" class="text-decoration-none d-block h-100" title="Open Outstanding Report">
                <div class="stat-card h-100">
                    <div class="stat-ico"><i class="fas fa-scale-balanced"></i></div>
                    <div class="stat-value" style="color:#be123c!important">Rs {{ number_format($balanceCards['total_outstanding'], 2) }}</div>
                    <div class="stat-label">Total Outstanding</div>
                    <div class="stat-sub">Owed by all customers — click for the report</div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <div class="stat-card h-100">
                <div class="stat-ico" style="background:linear-gradient(135deg,#16a34a,#14532d);box-shadow:0 6px 14px rgba(22,163,74,.3)"><i class="fas fa-hand-holding-dollar"></i></div>
                <div class="stat-value" style="color:#15803d!important">Rs {{ number_format($balanceCards['received_this_month'], 2) }}</div>
                <div class="stat-label">Received This Month</div>
                <div class="stat-sub">Payments received in {{ now()->format('F Y') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.outstanding') }}" class="text-decoration-none d-block h-100" title="Open Outstanding Report">
                <div class="stat-card h-100">
                    <div class="stat-ico" style="background:linear-gradient(135deg,#be123c,#4c0519);box-shadow:0 6px 14px rgba(190,18,60,.35)"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="stat-value" style="color:#be123c!important">Rs {{ number_format($balanceCards['over_90'], 2) }}</div>
                    <div class="stat-label">Over 90 Days</div>
                    <div class="stat-sub">{{ $balanceCards['over_90_customers'] }} {{ $balanceCards['over_90_customers'] === 1 ? 'customer' : 'customers' }} with 90+ day old balance</div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card dash-card shadow-sm h-100">
                <div class="card-header">
                    <div>
                        <h5><i class="fas fa-clock-rotate-left me-2"></i>Recent Bills</h5>
                        <span class="dh-sub">The most recently generated bills</span>
                    </div>
                    <a href="{{ route('saved.bills') }}" class="btn btn-light btn-sm fw-bold">All Saved Bills</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Bill No</th>
                                    <th>Customer</th>
                                    <th>Vehicle</th>
                                    <th>Date</th>
                                    <th class="text-end">Amount</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentBills as $bill)
                                    <tr>
                                        <td><span class="badge bg-primary">{{ $bill->bill_no }}</span></td>
                                        <td class="fw-semibold">{{ $bill->customer_name ?: $bill->customer?->customer_name }}</td>
                                        <td class="text-nowrap">{{ $bill->vehicle_number ?? '-' }}</td>
                                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($bill->bill_date)->format('d M Y') }}</td>
                                        <td class="text-end fw-bold text-nowrap">Rs {{ number_format($bill->total_amount, 2) }}</td>
                                        <td class="text-center">
                                            <a href="{{ route('bills.show', $bill) }}" class="btn btn-sm btn-primary">View</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted fw-bold py-4">No bills have been generated yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card dash-card shadow-sm mb-4">
                <div class="card-header">
                    <div>
                        <h5><i class="fas fa-chart-column me-2"></i>Last 7 Days Sale</h5>
                        <span class="dh-sub">Daily billed amount — total Rs {{ number_format($chartTotal, 2) }}</span>
                    </div>
                </div>
                <div class="card-body">
                    @if($chartTotal > 0)
                        <div class="chart-wrap">
                            <div class="chart-bars">
                                @foreach($chartDays as $day)
                                    <div class="chart-col {{ $day['isToday'] ? 'today' : '' }}" title="{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d M Y') }} — Rs {{ number_format($day['total'], 2) }}">
                                        <div class="chart-val">{{ $day['total'] > 0 ? number_format($day['total']) : '' }}</div>
                                        <div class="chart-bar" style="height: {{ $day['height'] }}%"></div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="chart-labels">
                                @foreach($chartDays as $day)
                                    <span class="{{ $day['isToday'] ? 'today' : '' }}">{{ $day['isToday'] ? 'Today' : $day['label'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="chart-empty">
                            <i class="fas fa-chart-column fa-2x mb-2 d-block" style="color:#fda4af"></i>
                            No bills were generated in the last 7 days — the chart will appear here as soon as the first bill is created.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card dash-card shadow-sm">
                <div class="card-header">
                    <div>
                        <h5><i class="fas fa-crown me-2"></i>Top Customers</h5>
                        <span class="dh-sub">Top customers of {{ now()->format('F Y') }}</span>
                    </div>
                </div>
                <div class="card-body">
                    @if($topCustomers->isNotEmpty())
                        <ul class="top-cust">
                            @foreach($topCustomers as $index => $row)
                                <li>
                                    <span class="tc-rank">{{ $index + 1 }}</span>
                                    <div class="tc-main">
                                        <div class="tc-name">{{ $row['name'] }}</div>
                                        <div class="tc-bar"><i style="width: {{ $row['width'] }}%"></i></div>
                                    </div>
                                    <div class="text-end">
                                        <div class="tc-amount">Rs {{ number_format($row['total'], 2) }}</div>
                                        <div class="tc-bills">{{ $row['bills'] }} {{ $row['bills'] === 1 ? 'bill' : 'bills' }}</div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="chart-empty py-3">
                            <i class="fas fa-users fa-2x mb-2 d-block" style="color:#fda4af"></i>
                            No bills have been generated this month yet.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-master>
