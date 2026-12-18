<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\CustomerLedgerService;

class DashboardController extends Controller
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }

    public function index()
    {
        $today = now()->toDateString();

        $todaySaleTotal = (float) Sale::whereDate('issue_date', $today)
            ->selectRaw('COALESCE(SUM(quantity * rate), 0) as total')
            ->value('total');

        $todayBillsCount = Bill::whereDate('bill_date', $today)->count();

        $customersCount = Customer::count();

        $monthSaleTotal = (float) Sale::whereYear('issue_date', now()->year)
            ->whereMonth('issue_date', now()->month)
            ->selectRaw('COALESCE(SUM(quantity * rate), 0) as total')
            ->value('total');

        $recentBills = Bill::with('customer')
            ->latest('bill_date')
            ->latest('id')
            ->take(8)
            ->get();

        // Last 7 days of billed totals (for the CSS bar chart).
        $chartStart = now()->subDays(6)->startOfDay();
        $dailyTotals = Bill::whereDate('bill_date', '>=', $chartStart->toDateString())
            ->selectRaw('bill_date, COALESCE(SUM(total_amount), 0) as total')
            ->groupBy('bill_date')
            ->pluck('total', 'bill_date');

        $chartDays = collect(range(6, 0))->map(function (int $daysAgo) use ($dailyTotals) {
            $date = now()->subDays($daysAgo);

            return [
                'date' => $date->toDateString(),
                'label' => $date->format('D'),
                'total' => (float) ($dailyTotals[$date->toDateString()] ?? 0),
                'isToday' => $daysAgo === 0,
            ];
        });

        $chartMax = max($chartDays->max('total'), 0);
        $chartDays = $chartDays->map(function (array $day) use ($chartMax) {
            $day['height'] = $chartMax > 0 ? max(3, (int) round($day['total'] / $chartMax * 100)) : 3;

            return $day;
        });

        $chartTotal = (float) $chartDays->sum('total');

        // Top customers by this month's billed amount.
        $topCustomers = Bill::whereYear('bill_date', now()->year)
            ->whereMonth('bill_date', now()->month)
            ->selectRaw('customer_id, COALESCE(SUM(total_amount), 0) as total, COUNT(*) as bills_count')
            ->groupBy('customer_id')
            ->orderByDesc('total')
            ->take(5)
            ->get()
            ->map(function (Bill $bill) {
                return [
                    'name' => $bill->customer?->customer_name
                        ?? Bill::where('customer_id', $bill->customer_id)->value('customer_name')
                        ?? 'Unknown',
                    'total' => (float) $bill->total,
                    'bills' => (int) $bill->bills_count,
                ];
            });

        $topMax = max($topCustomers->max('total') ?? 0, 0);
        $topCustomers = $topCustomers->map(function (array $row) use ($topMax) {
            $row['width'] = $topMax > 0 ? max(4, (int) round($row['total'] / $topMax * 100)) : 4;

            return $row;
        });

        // Outstanding (baqaya) cards — same service figures as the
        // Outstanding Report, so dashboard and report always agree.
        $balanceCards = $this->ledger->portfolioTotals(
            Customer::with(['bills', 'payments'])->get()
        );

        return view('dashboard', compact(
            'todaySaleTotal',
            'todayBillsCount',
            'customersCount',
            'monthSaleTotal',
            'recentBills',
            'chartDays',
            'chartTotal',
            'topCustomers',
            'balanceCards'
        ));
    }
}
