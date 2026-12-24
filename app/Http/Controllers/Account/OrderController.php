<?php

namespace App\Http\Controllers\Account;

use App\Exceptions\InvalidOrderTransitionException;
use App\Exceptions\MomoException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MomoService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private MomoService $momo,
    ) {}

    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = $request->user()->orders()->with('items.variant.product')->latest('id');

        if ($status) {
            if ($status === 'processing') {
                $query->whereIn('status', ['confirmed', 'packing']);
            } else {
                $query->where('status', $status);
            }
        }

        $orders = $query->paginate(10)->withQueryString();

        return view('account.orders.index', compact('orders', 'status'));
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        $order->load(['items.variant.product', 'payments']);

        return view('account.orders.show', compact('order'));
    }

    public function cancel(Request $request, Order $order)
    {
        $this->authorize('cancel', $order);

        try {
            $reason = trim((string) $request->input('reason', 'Khách hàng yêu cầu hủy đơn'));
            $this->orders->cancel($order, $request->user(), $reason ?: 'Khách hàng hủy đơn');
        } catch (InvalidOrderTransitionException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return back()->with('success', 'Đơn hàng đã được hủy và hoàn trả số lượng giữ kho.');
    }

    public function pay(Order $order)
    {
        $this->authorize('pay', $order);

        if (MomoService::isSimulated()) {
            return redirect()->route('momo.sandbox', $order);
        }

        try {
            $payUrl = $this->momo->createPayment($order);

            return redirect()->away($payUrl);
        } catch (MomoException $e) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['payment' => 'Không kết nối được MoMo ('.$e->getMessage().'). Bạn có thể dùng cổng giả lập MoMo Test bên dưới.']);
        }
    }
}
