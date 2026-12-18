<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Sale;

class DashboardController extends Controller
{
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

        return view('dashboard', compact(
            'todaySaleTotal',
            'todayBillsCount',
            'customersCount',
            'monthSaleTotal',
            'recentBills'
        ));
    }
}
