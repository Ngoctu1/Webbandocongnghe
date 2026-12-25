<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $counts = [
            'awaiting_payment' => Order::where('status', OrderStatus::AwaitingPayment)->count(),
            'pending'          => Order::where('status', OrderStatus::Pending)->count(),
            'confirmed'        => Order::where('status', OrderStatus::Confirmed)->count(),
            'shipping'         => Order::where('status', OrderStatus::Shipping)->count(),
        ];

        $revenueToday = (int) Order::whereDate('created_at', today())
            ->recognizedRevenue()
            ->sum('total');

        $revenueMonth = (int) Order::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->recognizedRevenue()
            ->sum('total');

        $revenueYear = now()->year;
        $yearOptions = [$revenueYear];
        $monthlyRevenue = array_fill(1, 12, 0);
        $orderStatusTotals = ['completed' => 0, 'cancelled' => 0, 'returned' => 0];
        if ($request->user()->hasPermission('report.view')) {
            $requestedYear = $request->integer('year', $revenueYear);
            if ($requestedYear >= 2000 && $requestedYear <= now()->year + 1) {
                $revenueYear = $requestedYear;
            }
            $firstDate = Order::min('created_at');
            $firstYear = $firstDate ? min((int) substr($firstDate, 0, 4), $revenueYear, now()->year) : min($revenueYear, now()->year);
            $yearOptions = range(now()->year + ($revenueYear > now()->year ? 1 : 0), max(2000, $firstYear));

            $monthExpression = DB::connection()->getDriverName() === 'sqlite'
                ? "CAST(strftime('%m', created_at) AS INTEGER)"
                : 'MONTH(created_at)';
            $rows = Order::recognizedRevenue()->whereYear('created_at', $revenueYear)
                ->selectRaw("{$monthExpression} as month_number, SUM(total) as revenue")
                ->groupByRaw($monthExpression)->get();
            foreach ($rows as $row) {
                $monthlyRevenue[(int) $row->month_number] = (int) $row->revenue;
            }
            $statusTotals = DB::table('orders')->whereYear('created_at', $revenueYear)
                ->whereIn('status', array_keys($orderStatusTotals))
                ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            foreach ($orderStatusTotals as $status => $count) {
                $orderStatusTotals[$status] = (int) ($statusTotals[$status] ?? 0);
            }
        }
        $yearTotal = array_sum($monthlyRevenue);

        $latestOrders = Order::with('user')->latest('id')->take(10)->get();

        $lowStockVariants = ProductVariant::with('product')
            ->whereRaw('on_hand <= reserved + 5')
            ->orderByRaw('(CASE WHEN on_hand > reserved THEN on_hand - reserved ELSE 0 END) ASC')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact('counts', 'revenueToday', 'revenueMonth', 'latestOrders', 'lowStockVariants', 'revenueYear', 'yearOptions', 'monthlyRevenue', 'yearTotal', 'orderStatusTotals'));
    }
}
