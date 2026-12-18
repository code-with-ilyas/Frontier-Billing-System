<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Outstanding Report — Billing Software</title>
    <x-brand-favicon />
    <style>
        body { font-family: Arial, sans-serif; color: #000; background: #f8f9fa; margin: 0; }
        .sheet { max-width: 1050px; margin: 20px auto; background: #fff; padding: 24px; box-shadow: 0 0 10px rgba(0,0,0,.1); }
        .company-header { text-align: center; border-bottom: 2px solid #4c0519; padding-bottom: 10px; margin-bottom: 16px; }
        .company-header h1 { font-size: 24px; font-weight: 900; margin: 0; letter-spacing: 2px; color: #4c0519; }
        .company-header .sub { color: #be123c; font-size: 12px; letter-spacing: 2px; }
        .meta { display: flex; justify-content: space-between; border: 1px solid #ddd; border-radius: 6px; padding: 10px 14px; margin-bottom: 14px; font-size: 13.5px; }
        .cards { display: flex; gap: 12px; margin-bottom: 14px; }
        .card-box { flex: 1; border: 1.5px solid #4c0519; border-radius: 8px; padding: 10px 14px; background: #fff7f8; text-align: center; }
        .card-box .v { font-size: 20px; font-weight: 900; }
        .card-box .l { font-size: 11px; letter-spacing: 1px; color: #881337; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        th { background: #4c0519; color: #fff; border: 1px solid #ddd; padding: 7px 8px; text-align: left; }
        td { border: 1px solid #ddd; padding: 7px 8px; }
        .num { text-align: right; }
        .due { color: #be123c; font-weight: bold; }
        .adv { color: #15803d; font-weight: bold; }
        .over90 { background: #ffe4e6; color: #be123c; font-weight: bold; }
        tfoot td { background: #4c0519; color: #fff; font-weight: bold; border-color: #4c0519; }
        .signatures { display: flex; justify-content: space-between; margin-top: 40px; font-size: 13.5px; }
        .toolbar { max-width: 1050px; margin: 14px auto 0; text-align: right; }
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
        <button type="button" onclick="window.print()">Print Report</button>
    </div>

    <div class="sheet">
        <div class="company-header">
            <h1>{{ $company->business_name }}</h1>
            @include('partials.print-company-contact')
            <div class="sub">BILLING SOFTWARE — OUTSTANDING REPORT</div>
        </div>

        <div class="meta">
            <div>
                <strong>Report:</strong> Customer-wise outstanding balances with aging<br>
                <strong>Customers listed:</strong> {{ $rows->count() }}
            </div>
            <div style="text-align:right">
                <strong>Print Date:</strong> {{ now()->format('d M Y') }}<br>
                <strong>Aging as of:</strong> {{ now()->format('d M Y') }}
            </div>
        </div>

        <div class="cards">
            <div class="card-box">
                <div class="v" style="color:#be123c">Rs {{ number_format($cards['total_outstanding'], 2) }}</div>
                <div class="l">Total Outstanding</div>
            </div>
            <div class="card-box">
                <div class="v" style="color:#15803d">Rs {{ number_format($cards['received_this_month'], 2) }}</div>
                <div class="l">Received This Month</div>
            </div>
            <div class="card-box">
                <div class="v" style="color:#be123c">Rs {{ number_format($cards['over_90'], 2) }}</div>
                <div class="l">Over 90 Days ({{ $cards['over_90_customers'] }} {{ $cards['over_90_customers'] === 1 ? 'customer' : 'customers' }})</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th class="num">Total Billed</th>
                    <th class="num">Total Received</th>
                    <th class="num">Outstanding</th>
                    <th class="num">Current</th>
                    <th class="num">31–60</th>
                    <th class="num">61–90</th>
                    <th class="num">Over 90</th>
                    <th>Last Payment</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><strong>{{ $row['customer']->customer_name }}</strong></td>
                        <td>{{ $row['customer']->phone ?: '—' }}</td>
                        <td class="num">{{ number_format($row['total_billed'], 2) }}</td>
                        <td class="num">{{ number_format($row['total_received'], 2) }}</td>
                        <td class="num {{ $row['outstanding'] > 0 ? 'due' : ($row['advance'] > 0 ? 'adv' : '') }}">
                            {{ $row['outstanding'] > 0 ? number_format($row['outstanding'], 2) : ($row['advance'] > 0 ? 'Advance '.number_format($row['advance'], 2) : 'Clear') }}
                        </td>
                        <td class="num">{{ $row['current'] > 0 ? number_format($row['current'], 2) : '—' }}</td>
                        <td class="num">{{ $row['days_31_60'] > 0 ? number_format($row['days_31_60'], 2) : '—' }}</td>
                        <td class="num">{{ $row['days_61_90'] > 0 ? number_format($row['days_61_90'], 2) : '—' }}</td>
                        <td class="num {{ $row['over_90'] > 0 ? 'over90' : '' }}">{{ $row['over_90'] > 0 ? number_format($row['over_90'], 2) : '—' }}</td>
                        <td>{{ $row['last_payment_date']?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;color:#666">No customers match this report.</td></tr>
                @endforelse
            </tbody>
            @if($rows->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="2">TOTAL</td>
                        <td class="num">{{ number_format($totals['total_billed'], 2) }}</td>
                        <td class="num">{{ number_format($totals['total_received'], 2) }}</td>
                        <td class="num">{{ number_format($totals['outstanding'], 2) }}</td>
                        <td class="num">{{ number_format($totals['current'], 2) }}</td>
                        <td class="num">{{ number_format($totals['days_31_60'], 2) }}</td>
                        <td class="num">{{ number_format($totals['days_61_90'], 2) }}</td>
                        <td class="num">{{ number_format($totals['over_90'], 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>

        <div class="signatures">
            <p><strong>Prepared By</strong> ....................................</p>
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
