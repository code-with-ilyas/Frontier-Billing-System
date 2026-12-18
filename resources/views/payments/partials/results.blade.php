{{-- Live-filter results region: stat cards + table + pagination swap together
     so the totals always match the filtered list. --}}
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
