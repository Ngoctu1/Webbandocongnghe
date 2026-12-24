<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Exceptions\OutOfStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orders,
    ) {}

    public function index(Request $request)
    {
        $query = Order::with('user')->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->input('payment_method'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }
        if ($request->filled('q')) {
            $kw = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($kw) {
                $sub->where('code', 'like', "%{$kw}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('full_name', 'like', "%{$kw}%")->orWhere('phone', 'like', "%{$kw}%")->orWhere('email', 'like', "%{$kw}%"));
            });
        }

        $orders = $query->paginate(20)->withQueryString();
        $statusCounts = Order::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.orders.index', compact('orders', 'statusCounts'));
    }

    public function show(Order $order)
    {
        $order->load(['user', 'items.variant.product', 'payments']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order)
    {
        $to = OrderStatus::from($request->input('status'));

        if ($to === OrderStatus::Shipping) {
            return back()->withErrors(['order' => 'Vui lòng nhập thông tin vận chuyển để xuất kho.']);
        }

        try {
            $this->orders->changeStatus($order, $to, $request->user(), $request->input('note'));
        } catch (InvalidOrderTransitionException|OutOfStockException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return back()->with('success', "Đã chuyển trạng thái đơn sang «{$to->label()}».");
    }

    public function storeShipment(Request $request, Order $order)
    {
        if ($order->status !== OrderStatus::Confirmed) {
            return back()->withErrors(['order' => 'Chỉ xuất kho đơn đã xác nhận.']);
        }
        $data = $request->validate([
            'carrier'     => ['required', 'string', 'max:50'],
            'tracking_no' => ['nullable', 'string', 'max:100'],
            'note'        => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($order, $data, $request) {
                $order->update([
                    'carrier'     => $data['carrier'],
                    'tracking_no' => $data['tracking_no'] ?? null,
                ]);
                if ($order->status === OrderStatus::Confirmed) {
                    $note = trim(($data['carrier']).(! empty($data['tracking_no']) ? ' - Mã vận đơn: '.$data['tracking_no'] : '').(! empty($data['note']) ? ' ('.$data['note'].')' : ''));
                    $this->orders->changeStatus($order, OrderStatus::Shipping, $request->user(), $note);
                }
            });
        } catch (InvalidOrderTransitionException|OutOfStockException $e) {
            return back()->withErrors(['order' => $e->getMessage()]);
        }

        return back()->with('success', 'Đã cập nhật thông tin vận chuyển và xuất kho.');
    }

    public function markCodPaid(Request $request, Order $order)
    {
        if ($order->payment_method !== PaymentMethod::Cod) {
            return back()->withErrors(['order' => 'Chỉ áp dụng xác nhận thu tiền cho đơn COD.']);
        }

        DB::transaction(function () use ($order, $request) {
            $codPayment = $order->payments()->where('method', PaymentMethod::Cod)->first();
            if ($codPayment) {
                $codPayment->update([
                    'status'  => PaymentRecordStatus::Success,
                    'message' => 'Đã thu tiền COD bởi '.$request->user()->full_name,
                    'paid_at' => now(),
                ]);
            } else {
                $order->payments()->create([
                    'method'  => PaymentMethod::Cod,
                    'amount'  => $order->total,
                    'status'  => PaymentRecordStatus::Success,
                    'message' => 'Đã thu tiền COD',
                    'paid_at' => now(),
                ]);
            }

            $order->update(['payment_status' => PaymentStatus::Paid]);
        });

        return back()->with('success', 'Đã xác nhận thu tiền COD thành công.');
    }
}
