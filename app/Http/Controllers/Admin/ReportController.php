<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());

        $validOrders = Order::whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where(fn ($q) => $q->where('payment_status', PaymentStatus::Paid)->orWhere('status', OrderStatus::Completed));

        $totalRevenue = (int) (clone $validOrders)->sum('total');
        $totalOrders = (clone $validOrders)->count();

        $byMethod = (clone $validOrders)
            ->select('payment_method', DB::raw('COUNT(*) as order_count'), DB::raw('SUM(total) as revenue'))
            ->groupBy('payment_method')
            ->get();

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.variant_id')
            ->whereBetween('orders.created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->where(function ($q) {
                $q->where('orders.payment_status', PaymentStatus::Paid->value)
                    ->orWhere('orders.status', OrderStatus::Completed->value);
            })
            ->select(
                'order_items.sku',
                'order_items.product_name',
                'order_items.variant_name',
                DB::raw('SUM(order_items.quantity) as qty_sold'),
                DB::raw('SUM(order_items.line_total) as revenue'),
                DB::raw('SUM(order_items.line_total - COALESCE(product_variants.cost_price, 0) * order_items.quantity) as est_profit')
            )
            ->groupBy('order_items.sku', 'order_items.product_name', 'order_items.variant_name')
            ->orderByDesc('revenue')
            ->take(10)
            ->get();

        $estimatedProfit = (int) $topProducts->sum('est_profit');

        return view('admin.reports.index', compact('from', 'to', 'totalRevenue', 'totalOrders', 'byMethod', 'topProducts', 'estimatedProfit'));
    }
}
