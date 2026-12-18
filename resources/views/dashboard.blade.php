<x-master>
    <div class="dash-header">
        <div>
            <h2>Assalam-o-Alaikum, {{ auth()->user()->name ?? 'Admin' }}</h2>
            <p>Aaj ka billing khulasa hazir hai — sales, bills aur top customers ek nazar mein.</p>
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
                <div class="stat-label">Aaj ki Sale</div>
                <div class="stat-sub">{{ now()->format('d M Y') }} ki kul sale</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-ico"><i class="fas fa-receipt"></i></div>
                <div class="stat-value">{{ $todayBillsCount }}</div>
                <div class="stat-label">Aaj ke Bills</div>
                <div class="stat-sub">Aaj generate honay walay bills</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-ico"><i class="fas fa-users"></i></div>
                <div class="stat-value">{{ $customersCount }}</div>
                <div class="stat-label">Kul Customers</div>
                <div class="stat-sub">System mein registered customers</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-ico"><i class="fas fa-chart-line"></i></div>
                <div class="stat-value">Rs {{ number_format($monthSaleTotal, 2) }}</div>
                <div class="stat-label">Is Mahine ki Sale</div>
                <div class="stat-sub">{{ now()->format('F Y') }} ki kul sale</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card dash-card shadow-sm h-100">
                <div class="card-header">
                    <div>
                        <h5><i class="fas fa-clock-rotate-left me-2"></i>Recent Bills</h5>
                        <span class="dh-sub">Sab se naye generate honay walay bills</span>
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
                                        <td colspan="6" class="text-center text-muted fw-bold py-4">Abhi tak koi bill nahi bana.</td>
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
                        <span class="dh-sub">Rozana billed amount — kul Rs {{ number_format($chartTotal, 2) }}</span>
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
                                    <span class="{{ $day['isToday'] ? 'today' : '' }}">{{ $day['isToday'] ? 'Aaj' : $day['label'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="chart-empty">
                            <i class="fas fa-chart-column fa-2x mb-2 d-block" style="color:#fda4af"></i>
                            Pichle 7 din mein koi bill nahi bana — pehla bill bante hi chart yahan nazar ayega.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card dash-card shadow-sm">
                <div class="card-header">
                    <div>
                        <h5><i class="fas fa-crown me-2"></i>Top Customers</h5>
                        <span class="dh-sub">{{ now()->format('F Y') }} ke sab se baray customers</span>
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
                            Is mahine abhi koi bill nahi bana.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-master>
