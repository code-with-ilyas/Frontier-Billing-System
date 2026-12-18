<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Customer khata (baqaya ledger) — single source of truth for every
 * baqaya figure shown in the system (khata page, bill print, customer
 * list, receipts).
 *
 * Rules (approved by the user, Phase B1):
 * - Baqaya = opening_balance + sum(bills) − sum(payments).
 *   A negative baqaya means the customer is in advance (credit).
 * - Payments always clear the OLDEST debit first (FIFO): the opening
 *   balance is the oldest debit, then bills oldest → newest. The
 *   customer never picks a bill; per-bill Paid/Partial/Unpaid status
 *   is derived from this allocation.
 * - Overpayment becomes advance automatically and is consumed by the
 *   next bill (a natural result of FIFO over the debit pool).
 * - Nothing is stored: every figure is computed on the fly from
 *   bills + payments, so editing or deleting a payment (or a bill
 *   total changing) instantly recomputes the whole khata.
 *
 * Ledger order (used for running balances and bill-print figures):
 * opening balance first, then bills and payments merged by date;
 * on the same date bills come before payments; remaining ties break
 * by record id.
 *
 * All money math is done in integer paisa to avoid float drift.
 */
class CustomerLedgerService
{
    private function paisa(float|int|string|null $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function rupees(int $paisa): float
    {
        return round($paisa / 100, 2);
    }

    /**
     * Ordered bills (ledger order) and payments for a customer.
     *
     * @return array{bills: Collection, payments: Collection}
     */
    private function records(Customer $customer): array
    {
        // Reuse eager-loaded relations when available (list pages
        // preload bills/payments to avoid N+1 queries).
        $bills = $customer->relationLoaded('bills')
            ? $customer->bills->sortBy(fn (Bill $b) => [$b->bill_date, $b->id])->values()
            : $customer->bills()->orderBy('bill_date')->orderBy('id')->get();

        $payments = $customer->relationLoaded('payments')
            ? $customer->payments->sortBy(fn (Payment $p) => [$p->payment_date, $p->id])->values()
            : $customer->payments()->orderBy('payment_date')->orderBy('id')->get();

        return ['bills' => $bills, 'payments' => $payments];
    }

    /**
     * Headline khata figures for a customer.
     *
     * @return array{opening_balance: float, total_bills: float, total_payments: float,
     *               baqaya: float, advance: float, last_payment: ?Payment}
     */
    public function summary(Customer $customer): array
    {
        ['bills' => $bills, 'payments' => $payments] = $this->records($customer);

        $opening = $this->paisa($customer->opening_balance);
        $totalBills = $bills->sum(fn (Bill $b) => $this->paisa($b->total_amount));
        $totalPayments = $payments->sum(fn (Payment $p) => $this->paisa($p->amount));
        $baqaya = $opening + $totalBills - $totalPayments;

        return [
            'opening_balance' => $this->rupees($opening),
            'total_bills' => $this->rupees($totalBills),
            'total_payments' => $this->rupees($totalPayments),
            'baqaya' => $this->rupees($baqaya),
            'advance' => $this->rupees(max(0, -$baqaya)),
            'last_payment' => $payments->last(),
        ];
    }

    public function baqaya(Customer $customer): float
    {
        return $this->summary($customer)['baqaya'];
    }

    /**
     * FIFO allocation of all payments across the debit pool
     * (opening balance first, then bills oldest → newest).
     *
     * @return array{opening: array{paid: float, remaining: float},
     *               bills: array<int, array{paid: float, remaining: float, status: string}>,
     *               advance: float}
     */
    public function allocations(Customer $customer): array
    {
        ['bills' => $bills, 'payments' => $payments] = $this->records($customer);

        $credit = $payments->sum(fn (Payment $p) => $this->paisa($p->amount));

        $openingDebit = $this->paisa($customer->opening_balance);
        $openingPaid = min($credit, max(0, $openingDebit));
        $credit -= $openingPaid;

        $billAllocations = [];
        foreach ($bills as $bill) {
            $debit = $this->paisa($bill->total_amount);
            $paid = min($credit, max(0, $debit));
            $credit -= $paid;
            $remaining = $debit - $paid;

            $billAllocations[$bill->id] = [
                'paid' => $this->rupees($paid),
                'remaining' => $this->rupees($remaining),
                'status' => $remaining <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Unpaid'),
            ];
        }

        return [
            'opening' => [
                'paid' => $this->rupees($openingPaid),
                'remaining' => $this->rupees(max(0, $openingDebit - $openingPaid)),
            ],
            'bills' => $billAllocations,
            'advance' => $this->rupees(max(0, $credit)),
        ];
    }

    /**
     * Chronological ledger entries with running balance.
     * Each entry: date (Carbon), type (opening|bill|payment), label,
     * debit, credit, balance (signed; negative = advance), bill/payment.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ledger(Customer $customer): array
    {
        ['bills' => $bills, 'payments' => $payments] = $this->records($customer);

        $entries = [];

        $opening = $this->paisa($customer->opening_balance);
        if ($opening !== 0) {
            $entries[] = [
                'date' => $customer->starting_date
                    ? Carbon::parse($customer->starting_date)
                    : ($bills->first()?->bill_date ? Carbon::parse($bills->first()->bill_date) : now()),
                'type' => 'opening',
                'label' => 'Opening Balance',
                'debit' => $opening,
                'credit' => 0,
                'sort' => 0,
                'bill' => null,
                'payment' => null,
            ];
        }

        foreach ($bills as $bill) {
            $entries[] = [
                'date' => Carbon::parse($bill->bill_date),
                'type' => 'bill',
                'label' => $bill->bill_no,
                'debit' => $this->paisa($bill->total_amount),
                'credit' => 0,
                'sort' => 1,
                'bill' => $bill,
                'payment' => null,
            ];
        }

        foreach ($payments as $payment) {
            $entries[] = [
                'date' => Carbon::parse($payment->payment_date),
                'type' => 'payment',
                'label' => $payment->receipt_no,
                'debit' => 0,
                'credit' => $this->paisa($payment->amount),
                'sort' => 2,
                'bill' => null,
                'payment' => $payment,
            ];
        }

        usort($entries, function (array $a, array $b) {
            $byDate = $a['date']->timestamp <=> $b['date']->timestamp;
            if ($byDate !== 0) {
                return $byDate;
            }
            $bySort = $a['sort'] <=> $b['sort'];
            if ($bySort !== 0) {
                return $bySort;
            }

            $aId = $a['bill']?->id ?? $a['payment']?->id ?? 0;
            $bId = $b['bill']?->id ?? $b['payment']?->id ?? 0;

            return $aId <=> $bId;
        });

        $balance = 0;
        foreach ($entries as &$entry) {
            $balance += $entry['debit'] - $entry['credit'];
            $entry['balance'] = $this->rupees($balance);
            $entry['debit'] = $this->rupees($entry['debit']);
            $entry['credit'] = $this->rupees($entry['credit']);
        }
        unset($entry);

        return $entries;
    }

    /**
     * Baqaya block figures for a single bill's print.
     *
     * - previous_balance: ledger balance immediately before this bill
     *   (negative = customer already in advance).
     * - total_payable: previous_balance + this bill's total.
     * - jama_after: payments received after this bill that FIFO
     *   allocates against debits up to & including this bill, so
     *   total_payable − jama_after = remaining_through_bill.
     * - allocated_to_bill / bill_remaining / bill_status: this bill's
     *   own FIFO position.
     * - current_baqaya: the customer's baqaya today (negative =
     *   advance). Equals remaining_through_bill when no later bill
     *   exists.
     *
     * Returns null when the bill has no linked customer (legacy
     * name-only bills have no khata).
     */
    public function billPrintFigures(Bill $bill): ?array
    {
        $customer = $bill->customer;
        if (! $customer) {
            return null;
        }

        $entries = $this->ledger($customer);
        $allocations = $this->allocations($customer);
        $summary = $this->summary($customer);

        $previous = 0;
        $paymentsBefore = 0;
        $debitsThrough = $this->paisa($customer->opening_balance);
        $found = false;

        foreach ($entries as $entry) {
            if ($entry['type'] === 'bill' && $entry['bill']->id === $bill->id) {
                $debitsThrough += $this->paisa($bill->total_amount);
                $found = true;
                break;
            }

            $previous = $this->paisa($entry['balance']);
            if ($entry['type'] === 'payment') {
                $paymentsBefore += $this->paisa($entry['credit']);
            }
            if ($entry['type'] === 'bill') {
                $debitsThrough += $this->paisa($entry['debit']);
            }
        }

        if (! $found) {
            return null;
        }

        $totalPayments = $this->paisa($summary['total_payments']);
        $billTotal = $this->paisa($bill->total_amount);
        $totalPayable = $previous + $billTotal;

        // Payments after this bill that clear debits up to this bill.
        $jamaAfter = min($totalPayments, $debitsThrough) - min($paymentsBefore, $debitsThrough);
        $remainingThrough = $totalPayable >= 0
            ? $totalPayable - $jamaAfter
            : -($totalPayments - $debitsThrough); // negative => advance through this bill

        $allocation = $allocations['bills'][$bill->id] ?? ['paid' => 0.0, 'remaining' => $this->rupees($billTotal), 'status' => 'Unpaid'];

        $laterBillsExist = collect($entries)
            ->skipWhile(fn ($e) => ! ($e['type'] === 'bill' && $e['bill']->id === $bill->id))
            ->skip(1)
            ->contains(fn ($e) => $e['type'] === 'bill');

        return [
            'previous_balance' => $this->rupees($previous),
            'bill_total' => $this->rupees($billTotal),
            'total_payable' => $this->rupees($totalPayable),
            'jama_after' => $this->rupees($jamaAfter),
            'remaining_through_bill' => $this->rupees($remainingThrough),
            'allocated_to_bill' => $allocation['paid'],
            'bill_remaining' => $allocation['remaining'],
            'bill_status' => $allocation['status'],
            'current_baqaya' => $summary['baqaya'],
            'current_advance' => $summary['advance'],
            'is_latest_bill' => ! $laterBillsExist,
        ];
    }

    /**
     * Baqaya block figures for a date-range (monthly) customer bill.
     * previous + period debits − period payments = balance at range
     * end, so the printed block always foots against the khata.
     */
    public function rangeFigures(Customer $customer, ?string $fromDate, ?string $toDate): array
    {
        $entries = $this->ledger($customer);
        $summary = $this->summary($customer);

        $from = $fromDate ? Carbon::parse($fromDate)->startOfDay() : null;
        $to = $toDate ? Carbon::parse($toDate)->endOfDay() : null;

        $previous = 0;
        $periodDebits = 0;
        $periodPayments = 0;

        foreach ($entries as $entry) {
            $date = $entry['date'];
            $inRange = (! $from || $date->gte($from)) && (! $to || $date->lte($to));

            // The opening balance is pre-system debt: it always belongs
            // to "pichla baqaya", never to this period's bill total
            // (which must match the printed sales total).
            if ($entry['type'] === 'opening') {
                $previous = $this->paisa($entry['balance']);
                continue;
            }

            if ($from && $date->lt($from)) {
                $previous = $this->paisa($entry['balance']);
                continue;
            }

            if ($inRange) {
                $periodDebits += $this->paisa($entry['debit']);
                $periodPayments += $this->paisa($entry['credit']);
            }
        }

        $totalPayable = $previous + $periodDebits;
        $balanceAtEnd = $totalPayable - $periodPayments;

        return [
            'previous_balance' => $this->rupees($previous),
            'period_total' => $this->rupees($periodDebits),
            'total_payable' => $this->rupees($totalPayable),
            'jama_in_range' => $this->rupees($periodPayments),
            'balance_at_end' => $this->rupees($balanceAtEnd),
            'current_baqaya' => $summary['baqaya'],
            'current_advance' => $summary['advance'],
        ];
    }
}
