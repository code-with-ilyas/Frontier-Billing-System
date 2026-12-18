<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerLedgerService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Outstanding (baqaya) report — Phase B2.
 *
 * Every figure comes from CustomerLedgerService (the same FIFO
 * math as the customer ledger and bill prints), so the report can
 * never disagree with a customer's khata.
 *
 * Filters: `search` (customer name) and `with_balance`
 * (default ON = only customers who owe money; OFF = everyone,
 * including advance and clear customers). The stat cards always
 * show portfolio-wide figures; the table totals row reflects the
 * filtered set.
 */
class OutstandingReportController extends Controller
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }

    public function index(Request $request)
    {
        [$rows, $totals, $cards] = $this->reportData($request);

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, 15)->values(),
            $rows->count(),
            15,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reports.outstanding', [
            'rows' => $paginator,
            'totals' => $totals,
            'cards' => $cards,
            'search' => (string) $request->input('search', ''),
            'withBalance' => $request->boolean('with_balance', true),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$rows, $totals] = $this->reportData($request);

        $filename = 'outstanding-report-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows, $totals) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Customer', 'Phone', 'Total Billed', 'Total Received', 'Outstanding', 'Current', '31-60', '61-90', 'Over 90', 'Last Payment']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['customer']->customer_name,
                    $row['customer']->phone ?? '',
                    number_format($row['total_billed'], 2, '.', ''),
                    number_format($row['total_received'], 2, '.', ''),
                    number_format($row['baqaya'], 2, '.', ''),
                    number_format($row['current'], 2, '.', ''),
                    number_format($row['days_31_60'], 2, '.', ''),
                    number_format($row['days_61_90'], 2, '.', ''),
                    number_format($row['over_90'], 2, '.', ''),
                    $row['last_payment_date']?->format('Y-m-d') ?? '',
                ]);
            }

            fputcsv($out, [
                'TOTAL',
                '',
                number_format($totals['total_billed'], 2, '.', ''),
                number_format($totals['total_received'], 2, '.', ''),
                number_format($totals['outstanding'], 2, '.', ''),
                number_format($totals['current'], 2, '.', ''),
                number_format($totals['days_31_60'], 2, '.', ''),
                number_format($totals['days_61_90'], 2, '.', ''),
                number_format($totals['over_90'], 2, '.', ''),
                '',
            ]);

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function print(Request $request)
    {
        [$rows, $totals, $cards] = $this->reportData($request);

        return view('reports.outstanding-print', compact('rows', 'totals', 'cards'));
    }

    /**
     * Filtered + sorted report rows, their totals, and the
     * portfolio-wide card figures.
     *
     * @return array{0: Collection, 1: array<string, float>, 2: array<string, mixed>}
     */
    private function reportData(Request $request): array
    {
        $customers = Customer::with(['bills', 'payments'])->get();

        $cards = $this->ledger->portfolioTotals($customers);

        $search = trim((string) $request->input('search', ''));
        $withBalance = $request->boolean('with_balance', true);

        $rows = $customers
            ->map(fn (Customer $customer) => $this->ledger->reportRow($customer))
            ->filter(function (array $row) use ($search, $withBalance) {
                if ($search !== '' && ! str_contains(strtolower($row['customer']->customer_name), strtolower($search))) {
                    return false;
                }
                if ($withBalance && $row['outstanding'] <= 0) {
                    return false;
                }

                return true;
            })
            ->sortBy(fn (array $row) => [-$row['outstanding'], strtolower($row['customer']->customer_name)])
            ->values();

        // Totals for the filtered set. The Outstanding total sums
        // only amounts actually owed (advance rows show negative in
        // the Outstanding column), so it always equals the sum of
        // the four aging buckets.
        $totals = [
            'total_billed' => round($rows->sum('total_billed'), 2),
            'total_received' => round($rows->sum('total_received'), 2),
            'outstanding' => round($rows->sum('outstanding'), 2),
            'current' => round($rows->sum('current'), 2),
            'days_31_60' => round($rows->sum('days_31_60'), 2),
            'days_61_90' => round($rows->sum('days_61_90'), 2),
            'over_90' => round($rows->sum('over_90'), 2),
        ];

        return [$rows, $totals, $cards];
    }
}
