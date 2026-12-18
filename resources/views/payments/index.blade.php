<x-master>
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h3 class="fw-bold mb-1" style="color:#4c0519">Payments</h3>
                <p class="text-muted mb-0">All received payments — receipts, edits and ledgers from here.</p>
            </div>
            <a href="{{ route('payments.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Receive Payment
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success text-center fw-bold shadow-sm">{{ session('success') }}</div>
        @endif

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-4">
                <div class="stat-card">
                    <div class="stat-ico"><i class="fas fa-receipt"></i></div>
                    <div class="stat-value">{{ number_format($totalPayments) }}</div>
                    <div class="stat-label">Payments (filtered)</div>
                </div>
            </div>
            <div class="col-6 col-md-4">
                <div class="stat-card">
                    <div class="stat-ico" style="background:linear-gradient(135deg,#16a34a,#14532d);box-shadow:0 6px 14px rgba(22,163,74,.3)"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="stat-value" style="color:#15803d!important">Rs {{ number_format($totalAmount, 2) }}</div>
                    <div class="stat-label">Total Received (filtered)</div>
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('payments.index') }}" class="card border-0 shadow-sm rounded-3 mb-3" data-live-filter data-live-target="#paymentsResults">
            <div class="card-body py-2">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold small mb-1">Search (Customer / Receipt No)</label>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="e.g. Ramzan or receipt number">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold small mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fw-bold small mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-auto">
                        @if(request()->hasAny(['search', 'from_date', 'to_date']))
                            <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        <div id="paymentsResults">
        <div class="card dash-card border-0 shadow-sm">
            <div class="card-header"><h5>Payments List</h5></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Receipt</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Method</th>
                                <th class="text-end">Amount</th>
                                <th>Note</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payments as $payment)
                                <tr>
                                    <td><a href="{{ route('payments.show', $payment) }}" class="fw-bold text-decoration-none">{{ $payment->receipt_no }}</a></td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</td>
                                    <td>
                                        <a href="{{ route('customers.khata', $payment->customer_id) }}" class="text-decoration-none">{{ $payment->customer->customer_name }}</a>
                                    </td>
                                    <td>
                                        @if($payment->method === 'cash')
                                            <span class="badge" style="background:#dcfce7;color:#15803d">Cash</span>
                                        @elseif($payment->method === 'bank')
                                            <span class="badge" style="background:#e0e7ff;color:#3730a3">Bank Transfer</span>
                                        @else
                                            <span class="badge" style="background:#fef3c7;color:#92400e">Cheque</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold" style="color:#15803d">Rs {{ number_format($payment->amount, 2) }}</td>
                                    <td>{{ $payment->note ?? '—' }}</td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ route('payments.show', $payment) }}" class="btn btn-outline-secondary btn-sm" title="Receipt"><i class="fas fa-receipt"></i></a>
                                        @if(auth()->user()->isAdmin())
                                        <a href="{{ route('payments.edit', $payment) }}" class="btn btn-warning btn-sm" title="Edit"><i class="fas fa-pen"></i></a>
                                        <form action="{{ route('payments.destroy', $payment) }}" method="POST" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" title="Delete"
                                                onclick="return confirm('Delete this payment? The ledger will be recalculated.')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No payments found. Receive the first payment.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-3">
            {{ $payments->links('pagination::bootstrap-5') }}
        </div>
        </div>
    </div>
</x-master>
