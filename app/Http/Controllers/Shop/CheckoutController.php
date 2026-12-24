<?php

namespace App\Http\Controllers\Shop;

use App\Enums\PaymentMethod;
use App\Exceptions\EmptyCartException;
use App\Exceptions\MomoException;
use App\Exceptions\OutOfStockException;
use App\Exceptions\PaymentMethodNotAllowedException;
use App\Exceptions\ProductUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MomoService;
use App\Services\ShippingFeeCalculator;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private CartService $carts,
        private CheckoutService $checkout,
        private ShippingFeeCalculator $shipping,
        private MomoService $momo,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $items = $this->carts->getItems($user);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Giỏ hàng của bạn đang trống.']);
        }

        if ($this->carts->invalidItems($items)->isNotEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => 'Giỏ hàng có sản phẩm không đủ tồn kho hoặc đã ngừng bán. Vui lòng điều chỉnh trước khi thanh toán.']);
        }

        $subtotal = $this->carts->subtotal($items);
        $shippingFee = $this->shipping->calculate($subtotal);
        $total = $subtotal + $shippingFee;
        $momoAllowed = MomoService::amountAllowed($total);
        $defaultAddress = $user->default_address ?? [];

        return view('shop.checkout.index', compact(
            'items',
            'subtotal',
            'shippingFee',
            'total',
            'momoAllowed',
            'defaultAddress'
        ));
    }

    public function store(CheckoutRequest $request)
    {
        try {
            $order = $this->checkout->placeOrder($request->user(), $request->validated());
        } catch (EmptyCartException|OutOfStockException|ProductUnavailableException $e) {
            return redirect()->route('cart.index')->withErrors(['cart' => $e->getMessage()]);
        } catch (PaymentMethodNotAllowedException $e) {
            return back()->withInput()->withErrors(['payment_method' => $e->getMessage()]);
        }

        if ($order->payment_method === PaymentMethod::Cod) {
            return redirect()->route('orders.show', $order)->with('success', 'Đặt hàng thành công! Nhân viên sẽ sớm xác nhận đơn của bạn.');
        }

        if (MomoService::isSimulated()) {
            return redirect()->route('momo.sandbox', $order);
        }

        try {
            $payUrl = $this->momo->createPayment($order);

            return redirect()->away($payUrl);
        } catch (MomoException $e) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['payment' => 'Không kết nối được cổng MoMo ('.$e->getMessage().'). Bạn có thể bấm "Thanh toán lại" hoặc dùng cổng giả lập MoMo Test bên dưới.']);
        }
    }
}
