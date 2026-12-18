<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Ledger — {{ $customer->customer_name }} — Billing Software</title>
    <x-brand-favicon />
    <style>
        body { font-family: Arial, sans-serif; color: #000; background: #f8f9fa; margin: 0; }
        .sheet { max-width: 800px; margin: 20px auto; background: #fff; padding: 24px; box-shadow: 0 0 10px rgba(0,0,0,.1); }
        .company-header { text-align: center; border-bottom: 2px solid #4c0519; padding-bottom: 10px; margin-bottom: 16px; }
        .company-header h1 { font-size: 24px; font-weight: 900; margin: 0; letter-spacing: 2px; color: #4c0519; }
        .company-header .sub { color: #be123c; font-size: 12px; letter-spacing: 2px; }
        .meta { display: flex; justify-content: space-between; border: 1px solid #ddd; border-radius: 6px; padding: 10px 14px; margin-bottom: 14px; font-size: 13.5px; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th { background: #4c0519; color: #fff; border: 1px solid #ddd; padding: 7px 8px; text-align: left; }
        td { border: 1px solid #ddd; padding: 7px 8px; }
        .num { text-align: right; }
        .credit { color: #15803d; font-weight: bold; }
        .balance { font-weight: bold; color: #be123c; }
        .balance-advance { font-weight: bold; color: #15803d; }
        .totals { margin-top: 16px; border: 1.5px solid #4c0519; border-radius: 8px; padding: 12px 16px; background: #fff7f8; }
        .totals table td { border: none; padding: 3px 0; }
        .signatures { display: flex; justify-content: space-between; margin-top: 40px; font-size: 13.5px; }
        .toolbar { max-width: 800px; margin: 14px auto 0; text-align: right; }
        .toolbar button { background: #be123c; color: #fff; border: 0; border-radius: 8px; padding: 9px 20px; font-weight: bold; cursor: pointer; }
        @media print {
            body { background: #fff; }
            .sheet { box-shadow: none; margin: 0; max-width: 100%; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    @php
        $company = \App\Models\CompanySetting::current();
    @endphp
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print Ledger</button>
    </div>

    <div class="sheet">
        <div class="company-header">
            <h1>{{ $company->business_name }}</h1>
            @include('partials.print-company-contact')
            <div class="sub">BILLING SOFTWARE — CUSTOMER LEDGER</div>
        </div>

        <div class="meta">
            <div>
                <strong>Customer:</strong> {{ $customer->customer_name }}<br>
                @if($customer->phone)
                    <strong>Phone:</strong> {{ $customer->phone }}<br>
                @endif
                @if($customer->vehicles->isNotEmpty())
                    <strong>Vehicle:</strong> {{ $customer->vehicles->pluck('vehicle_number')->implode(', ') }}<br>
                @endif
                <strong>Customer since:</strong> {{ $customer->starting_date ? \Carbon\Carbon::parse($customer->starting_date)->format('d M Y') : '—' }}
            </div>
            <div style="text-align:right">
                <strong>Print Date:</strong> {{ now()->format('d M Y') }}<br>
                <strong>Statement:</strong> Complete ledger (from start to today)
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th class="num">Bill (Debit)</th>
                    <th class="num">Received (Credit)</th>
                    <th class="num">Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td>{{ $entry['date']->format('d M Y') }}</td>
                        <td>
                            @if($entry['type'] === 'opening')
                                {{ $entry['label'] }}
                            @elseif($entry['type'] === 'bill')
                                Bill {{ $entry['bill']->bill_no }}{{ $entry['bill']->vehicle_number ? ' — '.$entry['bill']->vehicle_number : '' }}
                            @else
                                Received ({{ $entry['payment']->methodLabel() }}) — {{ $entry['payment']->receipt_no }}{{ $entry['payment']->note ? ' — '.$entry['payment']->note : '' }}
                            @endif
                        </td>
                        <td class="num">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '—' }}</td>
                        <td class="num credit">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '—' }}</td>
                        <td class="num {{ $entry['balance'] < 0 ? 'balance-advance' : 'balance' }}">
                            {{ $entry['balance'] < 0 ? 'Advance '.number_format(abs($entry['balance']), 2) : number_format($entry['balance'], 2) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:#666">No entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="totals">
            <table>
                <tr>
                    <td>Total Billed{{ $summary['opening_balance'] > 0 ? ' (incl. Opening Balance)' : '' }}</td>
                    <td class="num"><strong>Rs {{ number_format($summary['total_bills'] + $summary['opening_balance'], 2) }}</strong></td>
                </tr>
                <tr>
                    <td>Total Received</td>
                    <td class="num credit">Rs {{ number_format($summary['total_payments'], 2) }}</td>
                </tr>
                <tr style="border-top:2px solid #4c0519">
                    <td style="font-weight:900;color:{{ $summary['baqaya'] < 0 ? '#15803d' : '#be123c' }}">{{ $summary['baqaya'] < 0 ? 'Advance' : 'Balance Due' }}</td>
                    <td class="num" style="font-weight:900;color:{{ $summary['baqaya'] < 0 ? '#15803d' : '#be123c' }}">Rs {{ number_format(abs($summary['baqaya']), 2) }}</td>
                </tr>
            </table>
        </div>

        <div class="signatures">
            <p><strong>Customer Signature</strong> ....................................</p>
            <p><strong>Authorized Signature</strong> ....................................</p>
        </div>
        @include('partials.print-company-footer')
    </div>

    <script>
        /* auto-print + auto-close handled by partial below */
    </script>
    @include('partials.print-autoclose', ['autoPrint' => true])
</body>
</html>
