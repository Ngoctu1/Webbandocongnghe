<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;

class DashboardController extends Controller
{
    public function index()
    {
        $counts = [
            'awaiting_payment' => Order::where('status', OrderStatus::AwaitingPayment)->count(),
            'pending'          => Order::where('status', OrderStatus::Pending)->count(),
            'packing'          => Order::whereIn('status', [OrderStatus::Confirmed, OrderStatus::Packing])->count(),
            'shipping'         => Order::where('status', OrderStatus::Shipping)->count(),
        ];

        $revenueToday = (int) Order::whereDate('created_at', today())
            ->where(fn ($q) => $q->where('payment_status', PaymentStatus::Paid)->orWhere('status', OrderStatus::Completed))
            ->where('status', '!=', OrderStatus::Cancelled)
            ->sum('total');

        $revenueMonth = (int) Order::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->where(fn ($q) => $q->where('payment_status', PaymentStatus::Paid)->orWhere('status', OrderStatus::Completed))
            ->where('status', '!=', OrderStatus::Cancelled)
            ->sum('total');

        $latestOrders = Order::with('user')->latest('id')->take(10)->get();

        $lowStockVariants = ProductVariant::with('product')
            ->whereRaw('on_hand <= reserved + 5')
            ->orderByRaw('(CASE WHEN on_hand > reserved THEN on_hand - reserved ELSE 0 END) ASC')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact('counts', 'revenueToday', 'revenueMonth', 'latestOrders', 'lowStockVariants'));
    }
}
