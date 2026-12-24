<?php

namespace App\Http\Controllers\Shop;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MomoService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MomoController extends Controller
{
    public function __construct(
        private MomoService $momo,
    ) {}

    public function return(Request $request)
    {
        $payment = $this->momo->handleResult($request->query());

        if (! $payment) {
            return redirect()->route('orders.index')
                ->withErrors(['payment' => 'Kết quả thanh toán MoMo không hợp lệ hoặc sai chữ ký xác thực.']);
        }

        $order = $payment->order;
        if ($payment->status === PaymentRecordStatus::Success) {
            return redirect()->route('orders.show', $order)
                ->with('success', 'Thanh toán qua Ví MoMo thành công! Mã giao dịch: '.$payment->transaction_id);
        }

        return redirect()->route('orders.show', $order)
            ->withErrors(['payment' => 'Thanh toán MoMo chưa hoàn tất ('.($payment->message ?: 'Đã hủy giao dịch').'). Bạn có thể thanh toán lại trước khi đơn hết hạn.']);
    }

    public function ipn(Request $request)
    {
        $payload = $request->json()->all() ?: $request->all();
        $this->momo->handleResult($payload);

        return response()->noContent();
    }

    /** Trang giả lập cổng MoMo Test khi đang cấu hình môi trường MoMo Test */
    public function sandbox(Request $request, Order $order)
    {
        $isTestMomo = str_contains((string) config('services.momo.endpoint'), 'test-payment.momo.vn')
            || app()->environment(['local', 'testing']);
        abort_unless($isTestMomo, 404);
        $this->authorize('pay', $order);

        $payment = $order->payments()
            ->where('method', PaymentMethod::Momo)
            ->where('status', PaymentRecordStatus::Pending)
            ->whereNotNull('gateway_order_id')
            ->latest('id')
            ->first();

        if (! $payment) {
            $payment = $order->payments()->create([
                'method'           => PaymentMethod::Momo,
                'amount'           => $order->total,
                'status'           => PaymentRecordStatus::Pending,
                'gateway_order_id' => $order->code.'-'.now()->timestamp.'-'.random_int(100, 999),
                'request_id'       => (string) Str::uuid(),
            ]);
        }

        $successUrl = $this->momo->buildSimulatedReturnUrl($payment, 0);
        $cancelUrl = $this->momo->buildSimulatedReturnUrl($payment, 1006);

        return view('shop.checkout.momo-sandbox', compact('order', 'payment', 'successUrl', 'cancelUrl'));
    }
}
