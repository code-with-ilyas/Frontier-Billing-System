<x-master>
    @php
        $company = \App\Models\CompanySetting::current();
    @endphp
    <style>
        .receipt-sheet { max-width: 640px; margin: 0 auto; background: #fff; border-radius: 14px; box-shadow: 0 10px 30px rgba(76,5,25,.10); overflow: hidden; }
        .receipt-head { background: linear-gradient(135deg, #4c0519, #881337); color: #fff; padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; }
        .receipt-head h4 { margin: 0; font-weight: 900; letter-spacing: 1px; }
        .receipt-body { padding: 20px 22px; }
        .receipt-body table { width: 100%; border-collapse: collapse; font-size: 14.5px; }
        .receipt-body td { padding: 6px 0; border-bottom: 1px dashed #f3d7de; }
        .receipt-body td:last-child { text-align: right; font-weight: bold; }
        @media print {
            body * { visibility: hidden !important; }
            #receipt-area, #receipt-area * { visibility: visible !important; }
            #receipt-area { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
            .receipt-sheet { box-shadow: none; }
        }
    </style>

    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print" style="max-width:640px;margin:0 auto">
            <h4 class="fw-bold mb-0" style="color:#4c0519">Payment Receipt {{ $payment->receipt_no }}</h4>
            <div class="d-flex gap-2">
                <a href="{{ route('customers.khata', $payment->customer_id) }}" class="btn btn-outline-primary btn-sm">Ledger</a>
                <a href="{{ route('payments.create', ['customer_id' => $payment->customer_id]) }}" class="btn btn-outline-secondary btn-sm">New Payment</a>
                <a href="{{ route('payments.show', [$payment, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
                    <i class="fas fa-print me-1"></i> Print Receipt
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success text-center fw-bold shadow-sm no-print" style="max-width:640px;margin:0 auto 14px">{{ session('success') }}</div>
        @endif

        <div id="receipt-area">
            <div class="receipt-sheet">
                <div class="receipt-head">
                    <div>
                        <h4>{{ $company->business_name }}</h4>
                        @include('partials.print-company-contact')
                        <div style="font-size:11px;color:#fecdd3;letter-spacing:2px">BILLING SOFTWARE — PAYMENT RECEIPT</div>
                    </div>
                    <div class="text-end">
                        <div style="font-size:20px;font-weight:900">{{ $payment->receipt_no }}</div>
                        <div style="font-size:11px;color:#fecdd3">Receipt No.</div>
                    </div>
                </div>

                <div class="receipt-body">
                    <table>
                        <tr>
                            <td>Customer</td>
                            <td>{{ $payment->customer->customer_name }}</td>
                        </tr>
                        <tr>
                            <td>Date</td>
                            <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</td>
                        </tr>
                        <tr>
                            <td>Method</td>
                            <td>{{ $payment->methodLabel() }}</td>
                        </tr>
                        @if($payment->note)
                        <tr>
                            <td>Note</td>
                            <td>{{ $payment->note }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td style="font-size:16px;font-weight:900;color:#4c0519">Amount Received</td>
                            <td style="font-size:20px;font-weight:900;color:#15803d">Rs {{ number_format($payment->amount, 2) }}</td>
                        </tr>
                    </table>

                    <div class="rounded-3 p-3 mt-3" style="background:#fff7f8;border:1.5px solid #4c0519">
                        <table>
                            <tr>
                                <td>Total Billed{{ $summary['opening_balance'] > 0 ? ' (incl. Opening)' : '' }}</td>
                                <td>Rs {{ number_format($summary['total_bills'] + $summary['opening_balance'], 2) }}</td>
                            </tr>
                            <tr>
                                <td>Total Received (incl. this payment)</td>
                                <td style="color:#15803d">Rs {{ number_format($summary['total_payments'], 2) }}</td>
                            </tr>
                            <tr style="border-top:2px solid #4c0519">
                                <td style="font-weight:900;color:{{ $summary['baqaya'] < 0 ? '#15803d' : '#be123c' }}">{{ $summary['baqaya'] < 0 ? 'Advance' : 'Balance Due' }}</td>
                                <td style="font-weight:900;color:{{ $summary['baqaya'] < 0 ? '#15803d' : '#be123c' }}">Rs {{ number_format(abs($summary['baqaya']), 2) }}</td>
                            </tr>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between mt-5">
                        <p><strong>Customer Signature</strong> ....................</p>
                        <p><strong>Received By</strong> ....................</p>
                    </div>
                    @include('partials.print-company-footer')
                    <p class="text-center text-muted small mb-0 mt-3">This receipt has been recorded in your ledger.</p>
                </div>
            </div>
        </div>
    </div>
    @include('partials.print-autoclose', ['autoPrint' => request()->boolean('print')])
</x-master>
