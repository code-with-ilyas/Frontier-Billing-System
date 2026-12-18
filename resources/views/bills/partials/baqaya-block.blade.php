{{-- Baqaya block for printed bills. Figures come from
     CustomerLedgerService so they always match the customer khata.
     $baqaya: figures array; $isRange: true for monthly range bills. --}}
@php
    $fmt = fn ($v) => 'Rs '.number_format((float) $v, 2);
    $previous = (float) $baqaya['previous_balance'];
    $periodTotal = $isRange ? (float) $baqaya['period_total'] : (float) $baqaya['bill_total'];
    $totalPayable = (float) $baqaya['total_payable'];
    $jama = $isRange ? (float) $baqaya['jama_in_range'] : (float) $baqaya['jama_after'];
    $currentBaqaya = (float) $baqaya['current_baqaya'];
@endphp
<div style="margin-top:18px;border:1.5px solid #4c0519;border-radius:10px;padding:14px 16px;background:#fff7f8;">
    <div style="font-weight:900;color:#4c0519;letter-spacing:1px;font-size:13px;margin-bottom:8px;">BALANCE SUMMARY</div>

    <table style="width:100%;border-collapse:collapse;font-size:14px;color:#000;">
        <tr>
            <td style="padding:4px 0;">{{ $isRange ? 'This period total' : 'This bill total' }}</td>
            <td style="padding:4px 0;text-align:right;font-weight:bold;">{{ $fmt($periodTotal) }}</td>
        </tr>
        <tr>
            <td style="padding:4px 0;">{{ $previous < 0 ? 'Previous advance' : 'Previous Balance' }}</td>
            <td style="padding:4px 0;text-align:right;font-weight:bold;{{ $previous < 0 ? 'color:#15803d;' : '' }}">{{ $previous < 0 ? '− '.$fmt(abs($previous)) : $fmt($previous) }}</td>
        </tr>
        <tr style="border-top:1px dashed #be123c;">
            <td style="padding:6px 0;font-weight:900;color:#4c0519;">{{ $totalPayable < 0 ? 'Advance remaining' : 'Total Payable' }}</td>
            <td style="padding:6px 0;text-align:right;font-weight:900;color:#4c0519;">{{ $totalPayable < 0 ? $fmt(abs($totalPayable)) : $fmt($totalPayable) }}</td>
        </tr>
        @if($jama > 0)
        <tr>
            <td style="padding:4px 0;color:#15803d;">Received {{ $isRange ? '(in this period)' : '(after this bill)' }}</td>
            <td style="padding:4px 0;text-align:right;font-weight:bold;color:#15803d;">− {{ $fmt($jama) }}</td>
        </tr>
        @endif
        @if(! $isRange)
        <tr>
            <td style="padding:4px 0;font-size:12.5px;color:#555;">This bill (FIFO): {{ $baqaya['bill_status'] }} — received {{ $fmt($baqaya['allocated_to_bill']) }}, remaining {{ $fmt($baqaya['bill_remaining']) }}</td>
            <td></td>
        </tr>
        @endif
        @if(! $isRange && ! $baqaya['is_latest_bill'])
        <tr>
            <td style="padding:4px 0;">Balance through this bill</td>
            <td style="padding:4px 0;text-align:right;font-weight:bold;">{{ $baqaya['remaining_through_bill'] < 0 ? 'Advance '.$fmt(abs($baqaya['remaining_through_bill'])) : $fmt($baqaya['remaining_through_bill']) }}</td>
        </tr>
        @endif
        @if($isRange && abs((float) $baqaya['balance_at_end'] - $currentBaqaya) > 0.004)
        <tr>
            <td style="padding:4px 0;">Balance at period end</td>
            <td style="padding:4px 0;text-align:right;font-weight:bold;">{{ $baqaya['balance_at_end'] < 0 ? 'Advance '.$fmt(abs($baqaya['balance_at_end'])) : $fmt($baqaya['balance_at_end']) }}</td>
        </tr>
        @endif
        <tr style="border-top:2px solid #4c0519;">
            <td style="padding:7px 0;font-weight:900;color:{{ $currentBaqaya < 0 ? '#15803d' : '#be123c' }};font-size:15px;">{{ $currentBaqaya < 0 ? 'Advance' : 'Balance Due' }}</td>
            <td style="padding:7px 0;text-align:right;font-weight:900;color:{{ $currentBaqaya < 0 ? '#15803d' : '#be123c' }};font-size:15px;">{{ $fmt(abs($currentBaqaya)) }}</td>
        </tr>
    </table>
    <div style="font-size:11.5px;color:#7c5a66;margin-top:6px;">Figures taken from the customer ledger — payments always clear the oldest bill first.</div>
</div>
