<x-master>
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h3 class="fw-bold mb-1" style="color:#4c0519">Outstanding Report</h3>
                <p class="text-muted mb-0">Who owes how much — the oldest balances stand out in red. Sorted by outstanding, highest first.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('reports.outstanding.export', request()->query()) }}" data-live-href="{{ route('reports.outstanding.export') }}" class="btn btn-outline-primary">
                    <i class="fas fa-file-csv me-1"></i> Export CSV
                </a>
                <a href="{{ route('reports.outstanding.print', request()->query()) }}" data-live-href="{{ route('reports.outstanding.print') }}" target="_blank" rel="noopener" class="btn btn-primary">
                    <i class="fas fa-print me-1"></i> Print
                </a>
            </div>
        </div>

        {{-- Portfolio cards --}}
        <div class="row g-3 mt-2">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-ico"><i class="fas fa-scale-balanced"></i></div>
                    <div class="stat-value" style="color:#be123c!important">Rs {{ number_format($cards['total_outstanding'], 2) }}</div>
                    <div class="stat-label">Total Outstanding</div>
                    <div class="stat-sub">Owed by all customers right now</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-ico" style="background:linear-gradient(135deg,#16a34a,#14532d);box-shadow:0 6px 14px rgba(22,163,74,.3)"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="stat-value" style="color:#15803d!important">Rs {{ number_format($cards['received_this_month'], 2) }}</div>
                    <div class="stat-label">Received This Month</div>
                    <div class="stat-sub">Payments received in {{ now()->format('F Y') }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-ico" style="background:linear-gradient(135deg,#be123c,#4c0519);box-shadow:0 6px 14px rgba(190,18,60,.35)"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="stat-value" style="color:#be123c!important">Rs {{ number_format($cards['over_90'], 2) }}</div>
                    <div class="stat-label">Over 90 Days</div>
                    <div class="stat-sub">{{ $cards['over_90_customers'] }} {{ $cards['over_90_customers'] === 1 ? 'customer' : 'customers' }} with 90+ day old balance</div>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('reports.outstanding') }}" class="card border-0 shadow-sm rounded-3 mt-3" data-live-filter data-live-target="#outstandingResults">
            <div class="card-body py-2">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1">Search Customer</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Customer name...">
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mb-1">
                            <input type="hidden" name="with_balance" value="0">
                            <input class="form-check-input" type="checkbox" name="with_balance" value="1" id="withBalance" {{ $withBalance ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold small" for="withBalance">Only customers with balance</label>
                        </div>
                        <div class="form-text">Off shows advance &amp; clear customers too.</div>
                    </div>
                    <div class="col-auto">
                        @if($search !== '' || ! $withBalance)
                            <a href="{{ route('reports.outstanding') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        {{-- Report table --}}
        <div id="outstandingResults">
        <div class="card dash-card border-0 shadow-sm mt-3">
            <div class="card-header">
                <h5><i class="fas fa-file-invoice-dollar me-2"></i>Customer-wise Outstanding
                    <span class="dh-sub">Aging shows how old the unpaid amount is — payments always clear the oldest bill first</span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th class="text-end">Total Billed</th>
                                <th class="text-end">Total Received</th>
                                <th class="text-end">Outstanding</th>
                                <th class="text-end">Current<br><span class="fw-normal small">0–30 days</span></th>
                                <th class="text-end">31–60</th>
                                <th class="text-end">61–90</th>
                                <th class="text-end">Over 90</th>
                                <th>Last Payment</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                @php $customer = $row['customer']; @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('customers.khata', $customer) }}" class="fw-bold text-decoration-none">{{ $customer->customer_name }}</a>
                                        <div class="small text-muted">{{ $customer->phone ?: 'No phone number' }}</div>
                                    </td>
                                    <td class="text-end">{{ number_format($row['total_billed'], 2) }}</td>
                                    <td class="text-end" style="color:#15803d">{{ number_format($row['total_received'], 2) }}</td>
                                    <td class="text-end">
                                        @if($row['outstanding'] > 0)
                                            <span class="fw-bold" style="color:#be123c">{{ number_format($row['outstanding'], 2) }}</span>
                                            <div class="aging-bar" title="Current {{ number_format($row['current']) }} · 31–60 {{ number_format($row['days_31_60']) }} · 61–90 {{ number_format($row['days_61_90']) }} · Over 90 {{ number_format($row['over_90']) }}">
                                                @foreach(['current' => '#fda4af', 'days_31_60' => '#fbbf24', 'days_61_90' => '#f97316', 'over_90' => '#be123c'] as $bucket => $color)
                                                    @if($row[$bucket] > 0)
                                                        <i style="width:{{ round($row[$bucket] / $row['outstanding'] * 100, 1) }}%;background:{{ $color }}"></i>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @elseif($row['advance'] > 0)
                                            <span class="fw-bold" style="color:#15803d">Advance {{ number_format($row['advance'], 2) }}</span>
                                        @else
                                            <span class="text-muted">Clear</span>
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $row['current'] > 0 ? number_format($row['current'], 2) : '—' }}</td>
                                    <td class="text-end">{{ $row['days_31_60'] > 0 ? number_format($row['days_31_60'], 2) : '—' }}</td>
                                    <td class="text-end">{{ $row['days_61_90'] > 0 ? number_format($row['days_61_90'], 2) : '—' }}</td>
                                    <td class="text-end {{ $row['over_90'] > 0 ? 'over90-cell' : '' }}">{{ $row['over_90'] > 0 ? number_format($row['over_90'], 2) : '—' }}</td>
                                    <td class="text-nowrap">{{ $row['last_payment_date']?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ route('customers.khata', $customer) }}" class="btn btn-outline-primary btn-sm" title="View ledger"><i class="fas fa-book-open"></i> Ledger</a>
                                        @if($row['outstanding'] > 0)
                                            @if($customer->whatsappReminderUrl($row['outstanding']))
                                                <a href="{{ $customer->whatsappReminderUrl($row['outstanding']) }}" target="_blank" rel="noopener" class="btn btn-whatsapp btn-sm" title="Send WhatsApp reminder"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                                            @else
                                                <button type="button" class="btn btn-whatsapp btn-sm" disabled title="{{ $customer->phone ? 'Invalid WhatsApp number' : 'Add phone number' }}"><i class="fab fa-whatsapp"></i> WhatsApp</button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted fw-bold py-4">
                                        {{ $withBalance ? 'No customer has an outstanding balance. Everything is clear.' : 'No customers match this search.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($rows->total() > 0)
                            <tfoot>
                                <tr class="report-total-row">
                                    <td>TOTAL</td>
                                    <td class="text-end">{{ number_format($totals['total_billed'], 2) }}</td>
                                    <td class="text-end">{{ number_format($totals['total_received'], 2) }}</td>
                                    <td class="text-end">{{ number_format($totals['outstanding'], 2) }}</td>
                                    <td class="text-end">{{ number_format($totals['current'], 2) }}</td>
                                    <td class="text-end">{{ number_format($totals['days_31_60'], 2) }}</td>
                                    <td class="text-end">{{ number_format($totals['days_61_90'], 2) }}</td>
                                    <td class="text-end">{{ number_format($totals['over_90'], 2) }}</td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
            @if($rows->hasPages())
                <div class="card-footer bg-white border-0">
                    {{ $rows->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
        </div>

        <div class="alert mt-3 mb-0" style="background:#fff1f2;border:1px dashed #fda4af;color:#881337">
            The WhatsApp button opens a ready reminder message — sending is always your own tap, the system never messages anyone by itself. Customers without a phone number need one added (Customers → Edit) before the button activates.
        </div>
    </div>

    <style>
        .aging-bar{display:flex;height:5px;border-radius:3px;overflow:hidden;background:#f3d7de;margin-top:4px;margin-left:auto;width:110px}
        .aging-bar i{display:block;height:100%}
        .over90-cell{background:#ffe4e6!important;color:#be123c;font-weight:800}
        .report-total-row td{background:#4c0519!important;color:#fff;font-weight:800;border-color:#4c0519}
        .btn-whatsapp{background:#25d366!important;border-color:#1da851!important;color:#fff!important;font-weight:700}
        .btn-whatsapp:hover{background:#1da851!important;color:#fff!important}
        .btn-whatsapp:disabled{background:#d1d5db!important;border-color:#d1d5db!important;color:#6b7280!important;cursor:not-allowed}
    </style>
</x-master>
