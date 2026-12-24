<?php

namespace App\Http\Controllers\Shop;

use App\Exceptions\OutOfStockException;
use App\Exceptions\ProductUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddToCartRequest;
use App\Http\Requests\Shop\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private CartService $carts,
    ) {}

    public function index(Request $request)
    {
        $items = $this->carts->getItems($request->user());
        $invalidItems = $this->carts->invalidItems($items);
        $subtotal = $this->carts->subtotal($items);

        return view('shop.cart.index', compact('items', 'invalidItems', 'subtotal'));
    }

    public function store(AddToCartRequest $request)
    {
        try {
            $this->carts->add(
                $request->user(),
                (int) $request->input('variant_id'),
                (int) $request->input('quantity')
            );
        } catch (OutOfStockException|ProductUnavailableException $e) {
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        if ($request->boolean('buy_now')) {
            return redirect()->route('checkout.index');
        }

        return back()->with('success', 'Đã thêm sản phẩm vào giỏ hàng!');
    }

    public function update(UpdateCartItemRequest $request, CartItem $item)
    {
        $this->authorize('update', $item);

        try {
            $this->carts->updateQuantity($item, (int) $request->input('quantity'));
        } catch (OutOfStockException|ProductUnavailableException $e) {
            return back()->withErrors(['cart' => $e->getMessage()]);
        }

        return back()->with('success', 'Đã cập nhật số lượng.');
    }

    public function destroy(CartItem $item)
    {
        $this->authorize('delete', $item);
        $item->delete();

        return back()->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }
}
