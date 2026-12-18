<x-master>
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
            <div>
                <h3 class="fw-bold mb-1" style="color:#4c0519">{{ $customer->customer_name }} — Ledger</h3>
                <p class="text-muted mb-0">
                    @if($customer->phone)
                        <i class="fas fa-phone me-1"></i>{{ $customer->phone }} &bull;
                    @endif
                    @if($customer->vehicles->isNotEmpty())
                        Vehicle: {{ $customer->vehicles->pluck('vehicle_number')->implode(', ') }} &bull;
                    @endif
                    Customer since {{ $customer->starting_date ? \Carbon\Carbon::parse($customer->starting_date)->format('M Y') : '—' }}
                    @if($customer->description)
                        &bull; {{ $customer->description }}
                    @endif
                </p>
            </div>
            <div class="d-flex gap-2">
                @if($summary['baqaya'] > 0)
                    @if($customer->whatsappReminderUrl($summary['baqaya']))
                        <a href="{{ $customer->whatsappReminderUrl($summary['baqaya']) }}" target="_blank" rel="noopener" class="btn btn-whatsapp" title="Send WhatsApp reminder">
                            <i class="fab fa-whatsapp me-1"></i> WhatsApp Reminder
                        </a>
                    @else
                        <button type="button" class="btn btn-whatsapp" disabled title="{{ $customer->phone ? 'Invalid WhatsApp number' : 'Add phone number' }}">
                            <i class="fab fa-whatsapp me-1"></i> WhatsApp Reminder
                        </button>
                    @endif
                @endif
                <a href="{{ route('customers.khata.print', $customer) }}" target="_blank" class="btn btn-outline-primary">
                    <i class="fas fa-print me-1"></i> Print Ledger
                </a>
                <a href="{{ route('payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Receive Payment
                </a>
            </div>
        </div>

        <style>
            .btn-whatsapp{background:#25d366!important;border-color:#1da851!important;color:#fff!important;font-weight:700}
            .btn-whatsapp:hover{background:#1da851!important;color:#fff!important}
            .btn-whatsapp:disabled{background:#d1d5db!important;border-color:#d1d5db!important;color:#6b7280!important;cursor:not-allowed}
        </style>

        @if(session('success'))
            <div class="alert alert-success text-center fw-bold shadow-sm mt-3">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger text-center fw-bold shadow-sm mt-3">{{ session('error') }}</div>
        @endif

        {{-- Headline figures --}}
        <div class="row g-3 mt-2">
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-ico"><i class="fas fa-file-invoice"></i></div>
                    <div class="stat-value">Rs {{ number_format($summary['total_bills'] + $summary['opening_balance'], 2) }}</div>
                    <div class="stat-label">Total Billed{{ $summary['opening_balance'] > 0 ? ' (incl. Opening)' : '' }}</div>
                    @if($summary['opening_balance'] > 0)
                        <div class="stat-sub">Opening: Rs {{ number_format($summary['opening_balance'], 2) }}</div>
                    @endif
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-ico" style="background:linear-gradient(135deg,#16a34a,#14532d);box-shadow:0 6px 14px rgba(22,163,74,.3)"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="stat-value" style="color:#15803d!important">Rs {{ number_format($summary['total_payments'], 2) }}</div>
                    <div class="stat-label">Total Received</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-ico"><i class="fas fa-scale-balanced"></i></div>
                    @if($summary['baqaya'] > 0)
                        <div class="stat-value" style="color:#be123c!important">Rs {{ number_format($summary['baqaya'], 2) }}</div>
                        <div class="stat-label">Outstanding Balance</div>
                    @elseif($summary['baqaya'] < 0)
                        <div class="stat-value" style="color:#15803d!important">Rs {{ number_format($summary['advance'], 2) }}</div>
                        <div class="stat-label">Advance</div>
                        <div class="stat-sub">Will adjust against the next bill</div>
                    @else
                        <div class="stat-value" style="color:#15803d!important">Rs 0.00</div>
                        <div class="stat-label">Clear — nothing outstanding</div>
                    @endif
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-card">
                    <div class="stat-ico"><i class="fas fa-clock-rotate-left"></i></div>
                    @if($summary['last_payment'])
                        <div class="stat-value">{{ \Carbon\Carbon::parse($summary['last_payment']->payment_date)->format('d M Y') }}</div>
                        <div class="stat-label">Last Payment</div>
                        <div class="stat-sub">Rs {{ number_format($summary['last_payment']->amount, 2) }} — {{ $summary['last_payment']->receipt_no }}</div>
                    @else
                        <div class="stat-value">—</div>
                        <div class="stat-label">Last Payment</div>
                        <div class="stat-sub">No payments yet</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Date filter --}}
        <form method="GET" action="{{ route('customers.khata', $customer) }}" class="card border-0 shadow-sm rounded-3 mt-3" data-live-filter data-live-target="#ledgerResults">
            <div class="card-body py-2">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold small mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label fw-bold small mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-auto">
                        @if(request()->hasAny(['from_date', 'to_date']))
                            <a href="{{ route('customers.khata', $customer) }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                        @endif
                    </div>
                    <div class="col text-end">
                        <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary btn-sm">Customer Detail</a>
                        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary btn-sm">Customers List</a>
                    </div>
                </div>
            </div>
        </form>

        {{-- Ledger --}}
        <div id="ledgerResults">
        <div class="card dash-card border-0 shadow-sm mt-3">
            <div class="card-header">
                <h5>Ledger <span class="dh-sub">Every bill and payment in date order — payments always clear the oldest bill first (FIFO)</span></h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th class="text-end">Bill (Debit)</th>
                                <th class="text-end">Received (Credit)</th>
                                <th class="text-end">Balance</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($carryBalance !== null)
                                <tr class="table-secondary">
                                    <td colspan="4" class="fw-bold">Previous balance (before filter)</td>
                                    <td class="text-end fw-bold">{{ $carryBalance < 0 ? 'Advance Rs '.number_format(abs($carryBalance), 2) : 'Rs '.number_format($carryBalance, 2) }}</td>
                                    <td></td>
                                </tr>
                            @endif
                            @forelse($entries as $entry)
                                <tr>
                                    <td class="text-nowrap">{{ $entry['date']->format('d M Y') }}</td>
                                    <td>
                                        @if($entry['type'] === 'opening')
                                            <span class="badge bg-secondary">OPENING</span>
                                            {{ $entry['label'] }}
                                        @elseif($entry['type'] === 'bill')
                                            <span class="badge" style="background:#ffe4e6;color:#be123c">BILL</span>
                                            <a href="{{ route('bills.show', $entry['bill']) }}" class="fw-bold text-decoration-none">{{ $entry['bill']->bill_no }}</a>
                                            @if($entry['bill']->vehicle_number)
                                                <span class="text-muted">— {{ $entry['bill']->vehicle_number }}</span>
                                            @endif
                                            @php $alloc = $allocations['bills'][$entry['bill']->id] ?? null; @endphp
                                            @if($alloc)
                                                @if($alloc['status'] === 'Paid')
                                                    <span class="badge bg-success">Paid</span>
                                                @elseif($alloc['status'] === 'Partial')
                                                    <span class="badge bg-warning text-dark">Partial — remaining Rs {{ number_format($alloc['remaining'], 2) }}</span>
                                                @else
                                                    <span class="badge bg-danger">Unpaid</span>
                                                @endif
                                            @endif
                                        @else
                                            <span class="badge" style="background:#dcfce7;color:#15803d">RECEIVED</span>
                                            {{ $entry['payment']->methodLabel() }} —
                                            <a href="{{ route('payments.show', $entry['payment']) }}" class="fw-bold text-decoration-none">{{ $entry['payment']->receipt_no }}</a>
                                            @if($entry['payment']->note)
                                                <span class="text-muted">— {{ $entry['payment']->note }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-end">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '—' }}</td>
                                    <td class="text-end fw-bold" style="color:#15803d">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '—' }}</td>
                                    <td class="text-end fw-bold" style="color:{{ $entry['balance'] < 0 ? '#15803d' : '#be123c' }}">
                                        {{ $entry['balance'] < 0 ? 'Advance '.number_format(abs($entry['balance']), 2) : number_format($entry['balance'], 2) }}
                                    </td>
                                    <td class="text-center text-nowrap">
                                        @if($entry['type'] === 'payment')
                                            <a href="{{ route('payments.show', $entry['payment']) }}" class="btn btn-outline-secondary btn-sm" title="Receipt"><i class="fas fa-receipt"></i></a>
                                            @if(auth()->user()->isAdmin())
                                            <a href="{{ route('payments.edit', $entry['payment']) }}" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-pen"></i></a>
                                            <form action="{{ route('payments.destroy', $entry['payment']) }}" method="POST" class="d-inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                    onclick="return confirm('Delete this payment? The ledger will be recalculated.')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        @elseif($entry['type'] === 'bill')
                                            <a href="{{ route('bills.show', $entry['bill']) }}" class="btn btn-info btn-sm" title="View bill"><i class="fas fa-eye"></i></a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No entries in this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="alert mt-3 mb-0" style="background:#fff1f2;border:1px dashed #fda4af;color:#881337">
            The outstanding balance rises with every bill and falls with every payment. The system always calculates it for you — nothing to work out by hand.
        </div>
        </div>
    </div>
</x-master>
