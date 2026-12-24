# Services, Form Requests, Exceptions, Jobs

## 1. Services (`app/Services`)

| Service | Trách nhiệm | Được gọi từ |
| --- | --- | --- |
| `CartService` | Thêm, sửa, xóa dòng giỏ; kiểm tra tồn; đếm số món | `CartController`, View Composer |
| `CheckoutService` | Tạo đơn từ giỏ trong transaction, tính tiền, giữ hàng | `CheckoutController` |
| `InventoryService` | Giữ hàng, trả hàng, xuất kho, nhập kho, điều chỉnh, ghi `stock_movements` | `CheckoutService`, `OrderService`, `Admin\InventoryController` |
| `OrderService` | Chuyển trạng thái đơn đúng luật, ghi log, xử lý tác dụng phụ | `Account\OrderController`, `Admin\OrderController`, `MomoService`, Job |
| `MomoService` | Gọi API MoMo, ký và kiểm tra chữ ký, cập nhật kết quả | `CheckoutController`, `Account\OrderController`, `MomoController`, Job |
| `ShippingFeeCalculator` | Tính phí giao hàng | `CheckoutController`, `CheckoutService` |

### 1.1. `InventoryService`

Giữ hàng bằng câu UPDATE có điều kiện, không cần đọc trước nên không bị hai người cùng mua món cuối:

```php
class InventoryService
{
    public function reserve(int $variantId, int $qty): void
    {
        $ok = Inventory::where('variant_id', $variantId)
            ->whereRaw('on_hand - reserved >= ?', [$qty])
            ->increment('reserved', $qty);
        if (! $ok) throw new OutOfStockException($variantId);
    }

    public function release(int $variantId, int $qty): void
    {
        Inventory::where('variant_id', $variantId)
            ->where('reserved', '>=', $qty)
            ->decrement('reserved', $qty);
    }

    /** Xuất kho khi đơn chuyển sang shipping */
    public function ship(OrderItem $item, ?int $userId): void
    {
        Inventory::where('variant_id', $item->variant_id)->update([
            'on_hand'  => DB::raw('on_hand - '.(int) $item->quantity),
            'reserved' => DB::raw('reserved - '.(int) $item->quantity),
        ]);
        $this->log($item->variant_id, 'ship', -$item->quantity, 'order', $item->order_id, $userId);
    }

    /** Nhập kho; $serials là mảng chuỗi nếu biến thể track_serial */
    public function receive(int $variantId, int $qty, ?int $unitCost, array $serials, int $userId, ?string $note): void
    {
        DB::transaction(function () use (...) {
            Inventory::where('variant_id', $variantId)->increment('on_hand', $qty);
            foreach ($serials as $s) {
                ProductSerial::create(['variant_id' => $variantId, 'serial_no' => $s, 'status' => 'in_stock']);
            }
            if ($unitCost !== null) ProductVariant::whereKey($variantId)->update(['cost_price' => $unitCost]);
            $this->log($variantId, 'receive', $qty, null, null, $userId, $note, $unitCost);
        });
    }

    /** Điều chỉnh: $delta âm hoặc dương, không cho on_hand < reserved */
    public function adjust(int $variantId, int $delta, int $userId, string $reason): void { /* ... */ }
}
```

### 1.2. `CartService`

```php
class CartService
{
    public function getCart(User $user): Cart
    {
        return $user->cart()->firstOrCreate([]);
    }

    public function add(User $user, int $variantId, int $qty): void
    {
        $variant = ProductVariant::with('product', 'inventory')->findOrFail($variantId);
        if ((int) $variant->product->status !== 1 || $variant->final_price <= 0) {
            throw new ProductUnavailableException();
        }

        $cart = $this->getCart($user);
        $item = $cart->items()->firstOrNew(['variant_id' => $variantId]);
        $newQty = ($item->quantity ?? 0) + $qty;

        if ($newQty > $variant->available) {
            throw new OutOfStockException($variantId, "Chỉ còn {$variant->available} sản phẩm.");
        }
        $item->quantity = $newQty;
        $item->save();
    }

    public function updateQuantity(CartItem $item, int $qty): void { /* kiểm tra tồn như trên */ }

    public function count(User $user): int
    {
        return (int) $user->cart?->items()->sum('quantity');
    }

    /** Dòng không hợp lệ: sản phẩm ẩn/xóa, hết hàng, vượt tồn */
    public function invalidItems(Cart $cart): Collection { /* ... */ }
}
```

Giỏ hàng **không giữ hàng**: chỉ khi bấm Đặt hàng mới tăng `reserved`.

### 1.3. `ShippingFeeCalculator`

Quy tắc đơn giản, cấu hình trong `config/shop.php`:

```php
return [
    'free_shipping_from' => 500000,   // đơn từ 500.000đ miễn phí
    'shipping_fee'       => 30000,
    'momo_payment_ttl'   => 15,       // phút
];
```

### 1.4. `CheckoutService`

```php
class CheckoutService
{
    public function __construct(
        private InventoryService $inventory,
        private ShippingFeeCalculator $shipping,
    ) {}

    public function placeOrder(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            $cart = $user->cart()->lockForUpdate()->firstOrFail();
            $items = $cart->items()->with('variant.product')->get();
            if ($items->isEmpty()) throw new EmptyCartException();

            // 1. Tính tiền ở server
            $lines = $items->map(function (CartItem $ci) {
                $v = $ci->variant;
                if (! $v || (int) $v->product->status !== 1) throw new ProductUnavailableException();
                return [
                    'variant_id'   => $v->id,
                    'product_name' => $v->product->name,
                    'variant_name' => $v->name,
                    'sku'          => $v->sku,
                    'unit_price'   => $v->final_price,
                    'quantity'     => $ci->quantity,
                    'line_total'   => $v->final_price * $ci->quantity,
                ];
            });
            $subtotal    = $lines->sum('line_total');
            $shippingFee = $this->shipping->calculate($subtotal);
            $total       = $subtotal + $shippingFee;
            $method      = PaymentMethod::from($data['payment_method']);

            if ($method === PaymentMethod::Momo && ! MomoService::amountAllowed($total)) {
                throw new PaymentMethodNotAllowedException('Đơn vượt hạn mức thanh toán MoMo.');
            }

            // 2. Giữ hàng (theo thứ tự variant_id để tránh deadlock)
            foreach ($lines->sortBy('variant_id') as $l) {
                $this->inventory->reserve($l['variant_id'], $l['quantity']);
            }

            // 3. Tạo đơn
            $isMomo = $method === PaymentMethod::Momo;
            $order = Order::create([
                'code'             => 'TMP-'.Str::uuid(),
                'user_id'          => $user->id,
                'status'           => $isMomo ? OrderStatus::AwaitingPayment : OrderStatus::Pending,
                'payment_method'   => $method,
                'payment_status'   => PaymentStatus::Unpaid,
                'subtotal'         => $subtotal,
                'shipping_fee'     => $shippingFee,
                'total'            => $total,
                'shipping_address' => Arr::only($data, ['receiver_name', 'phone', 'province', 'ward', 'street']),
                'note'             => $data['note'] ?? null,
                'expires_at'       => $isMomo ? now()->addMinutes(config('shop.momo_payment_ttl')) : null,
            ]);
            $order->update(['code' => 'DH'.now()->format('ymd').str_pad($order->id, 6, '0', STR_PAD_LEFT)]);
            $order->items()->createMany($lines->all());
            $order->statusLogs()->create(['from_status' => null, 'to_status' => $order->status, 'changed_by' => $user->id]);

            // 4. COD: tạo luôn bản ghi payments chờ thu tiền
            if (! $isMomo) {
                $order->payments()->create(['method' => $method, 'amount' => $total, 'status' => 'pending']);
            }

            // 5. Lưu địa chỉ nếu khách chọn, xóa giỏ
            if (! empty($data['save_address'])) { /* tạo Address */ }
            $cart->items()->delete();

            return $order;
        });
    }
}
```

Mã đơn có dạng `DH` + `yyMMdd` + id 6 chữ số, ví dụ `DH261224000123`: dựa trên id nên không bao giờ trùng.

### 1.5. `OrderService`

```php
class OrderService
{
    public function __construct(private InventoryService $inventory) {}

    public function changeStatus(Order $order, OrderStatus $to, ?User $by, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $to, $by, $note) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $from  = $order->status;
            if (! $from->canTransitionTo($to)) {
                throw new InvalidOrderTransitionException("Không thể chuyển từ {$from->label()} sang {$to->label()}.");
            }

            match ($to) {
                OrderStatus::Cancelled => $this->onCancelled($order),
                OrderStatus::Shipping  => $this->onShipping($order, $by),
                OrderStatus::Packing   => null,     // gán serial ở bước riêng
                OrderStatus::Delivered => $this->onDelivered($order),
                default => null,
            };

            $order->update(['status' => $to] + ($to === OrderStatus::Cancelled ? ['cancelled_at' => now()] : []));
            $order->statusLogs()->create([
                'from_status' => $from, 'to_status' => $to, 'changed_by' => $by?->id, 'note' => $note,
            ]);
        });
    }

    private function onCancelled(Order $order): void
    {
        foreach ($order->items as $i) $this->inventory->release($i->variant_id, $i->quantity);
        ProductSerial::whereIn('order_item_id', $order->items->pluck('id'))
            ->update(['status' => 'in_stock', 'order_item_id' => null]);
        $order->payments()->where('status', 'pending')->update(['status' => 'failed']);
        // Đơn MoMo đã trả tiền mà bị hủy → nhân viên hoàn tiền thủ công trên cổng MoMo, rồi đặt payment_status = refunded
    }

    private function onShipping(Order $order, ?User $by): void
    {
        foreach ($order->items as $i) {
            if ($i->variant->track_serial && $i->serials()->count() !== $i->quantity) {
                throw new InvalidOrderTransitionException("Chưa gán đủ serial cho {$i->product_name}.");
            }
            $this->inventory->ship($i, $by?->id);
        }
    }

    private function onDelivered(Order $order): void
    {
        $order->shipments()->latest()->first()?->update(['status' => 'delivered', 'delivered_at' => now()]);
        // Giai đoạn 2: tạo warranties cho các serial, starts_at = hôm nay
    }

    /** Khách hoặc nhân viên hủy */
    public function cancel(Order $order, User $by, string $reason): void
    {
        $this->changeStatus($order, OrderStatus::Cancelled, $by, $reason);
    }
}
```

### 1.6. `MomoService`

Luồng và quy tắc xem [08-gio-hang-thanh-toan.md](08-gio-hang-thanh-toan.md).

```php
class MomoService
{
    public function __construct(private OrderService $orders) {}

    public static function amountAllowed(int $amount): bool
    {
        return $amount >= config('services.momo.min_amount') && $amount <= config('services.momo.max_amount');
    }

    /** Tạo payment mới và trả về payUrl */
    public function createPayment(Order $order): string
    {
        $c = config('services.momo');
        $payment = $order->payments()->create([
            'method'           => PaymentMethod::Momo,
            'amount'           => $order->total,
            'status'           => 'pending',
            'gateway_order_id' => $order->code.'-'.now()->timestamp,
            'request_id'       => (string) Str::uuid(),
        ]);

        $body = [
            'partnerCode' => $c['partner_code'],
            'accessKey'   => $c['access_key'],
            'requestId'   => $payment->request_id,
            'amount'      => (string) (int) $order->total,
            'orderId'     => $payment->gateway_order_id,
            'orderInfo'   => 'Thanh toan don hang '.$order->code,
            'redirectUrl' => $c['redirect_url'],
            'ipnUrl'      => $c['ipn_url'],
            'requestType' => $c['request_type'],       // captureWallet hoặc payWithATM
            'extraData'   => '',
            'lang'        => 'vi',
        ];
        $body['signature'] = $this->sign(Arr::only($body, [
            'accessKey', 'amount', 'extraData', 'ipnUrl', 'orderId', 'orderInfo',
            'partnerCode', 'redirectUrl', 'requestId', 'requestType',
        ]));

        try {
            $res = Http::timeout(30)->post($c['endpoint'].'/v2/gateway/api/create', $body)->json();
        } catch (\Throwable $e) {
            $payment->update(['status' => 'failed', 'message' => $e->getMessage()]);
            throw new MomoException('Không kết nối được MoMo', previous: $e);
        }

        if (($res['resultCode'] ?? -1) !== 0 || empty($res['payUrl'])) {
            $payment->update(['status' => 'failed', 'result_code' => $res['resultCode'] ?? null,
                              'message' => $res['message'] ?? null, 'raw_response' => $res]);
            throw new MomoException($res['message'] ?? 'MoMo từ chối yêu cầu');
        }

        $payment->update(['pay_url' => $res['payUrl']]);
        return $res['payUrl'];
    }

    /** Kết quả từ redirect hoặc IPN: kiểm tra chữ ký rồi áp dụng */
    public function handleResult(array $data): ?Payment
    {
        $fields = ['accessKey', 'amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType',
                   'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'];
        $toSign = ['accessKey' => config('services.momo.access_key')] + Arr::only($data, $fields);

        if (! isset($data['signature']) || ! hash_equals($this->sign($toSign), $data['signature'])) {
            Log::warning('MoMo: sai chữ ký', $data);
            return null;
        }
        return $this->applyResult($data);
    }

    /** Hỏi lại trạng thái giao dịch (dùng cho job và khi không nhận được IPN) */
    public function query(Payment $payment): array
    {
        $c = config('services.momo');
        $body = [
            'partnerCode' => $c['partner_code'],
            'accessKey'   => $c['access_key'],
            'requestId'   => (string) Str::uuid(),
            'orderId'     => $payment->gateway_order_id,
            'lang'        => 'vi',
        ];
        $body['signature'] = $this->sign(Arr::only($body, ['accessKey', 'orderId', 'partnerCode', 'requestId']));
        return Http::timeout(30)->post($c['endpoint'].'/v2/gateway/api/query', $body)->json();
    }

    /** Cập nhật payments và đơn; chạy nhiều lần vẫn cho cùng kết quả */
    public function applyResult(array $data): ?Payment
    {
        return DB::transaction(function () use ($data) {
            $payment = Payment::where('gateway_order_id', $data['orderId'] ?? '')->lockForUpdate()->first();
            if (! $payment) return null;
            if ($payment->status === PaymentRecordStatus::Success) return $payment;   // đã xử lý
            if ((int) $data['amount'] !== (int) $payment->amount) {
                Log::error('MoMo: lệch số tiền', $data);
                return null;
            }

            $order = $payment->order;
            if ((int) $data['resultCode'] === 0) {
                $payment->update([
                    'status' => 'success', 'transaction_id' => (string) $data['transId'],
                    'result_code' => 0, 'message' => $data['message'] ?? null,
                    'raw_response' => $data, 'paid_at' => now(),
                ]);
                $order->update(['payment_status' => PaymentStatus::Paid]);
                if ($order->status === OrderStatus::AwaitingPayment) {
                    $this->orders->changeStatus($order, OrderStatus::Pending, null, 'Thanh toán MoMo thành công');
                } else {
                    // Đơn đã bị hủy trước khi tiền về → cần hoàn tiền
                    Log::warning("MoMo: đơn {$order->code} đã hủy nhưng nhận được tiền");
                }
            } else {
                $payment->update([
                    'status' => 'failed', 'result_code' => (int) $data['resultCode'],
                    'message' => $data['message'] ?? null, 'raw_response' => $data,
                ]);
            }
            return $payment;
        });
    }

    private function sign(array $fields): string
    {
        ksort($fields);
        $raw = collect($fields)->map(fn ($v, $k) => "{$k}={$v}")->implode('&');
        return hash_hmac('sha256', $raw, config('services.momo.secret_key'));
    }
}
```

Lưu ý: `sign()` sắp xếp khóa theo bảng chữ cái, trùng với thứ tự MoMo quy định. Giá trị phải giữ **nguyên văn** như MoMo gửi (không ép kiểu) khi kiểm tra chữ ký.

## 2. Form Requests (`app/Http/Requests`)

| Request | Quy tắc chính |
| --- | --- |
| `RegisterRequest` | `full_name: required,string,max:150`; `email: required,email,max:191,unique:users`; `phone: required,regex:/^0(3\|5\|7\|8\|9)[0-9]{8}$/,unique:users`; `password: required,string,min:8,confirmed` |
| `LoginRequest` | `email: required,email`; `password: required,string`; `remember: nullable,boolean` |
| `UpdateProfileRequest` | như đăng ký nhưng `unique` bỏ qua chính mình (`Rule::unique('users')->ignore($this->user()->id)`), không có mật khẩu |
| `UpdatePasswordRequest` | `current_password: required,current_password`; `password: required,min:8,confirmed` |
| `AddressRequest` | `receiver_name: required,max:150`; `phone: required,regex`; `province, ward: required,max:100`; `street: required,max:255`; `is_default: boolean` |
| `AddToCartRequest` | `variant_id: required,exists:product_variants,id`; `quantity: required,integer,min:1,max:10` |
| `UpdateCartItemRequest` | `quantity: required,integer,min:1,max:10` |
| `CheckoutRequest` | như `AddressRequest` + `note: nullable,max:500`; `payment_method: required,in:cod,momo`; `save_address: boolean` |
| `ProductRequest` | `category_id, brand_id: required,exists`; `name: required,max:200`; `description: nullable`; `specs: nullable,array`; `warranty_months: required,integer,min:0,max:60` |
| `VariantRequest` | `sku: required,max:60,unique` (bỏ qua chính nó); `color, config: nullable,max`; `price, sale_price, cost_price: nullable,integer,min:0` (loại bỏ khỏi dữ liệu nếu thiếu quyền); `track_serial: boolean` |
| `ReceiveStockRequest` | `items: required,array,min:1`; `items.*.variant_id: required,exists`; `items.*.quantity: required,integer,min:1`; `items.*.unit_cost: nullable,integer,min:0`; `items.*.serials: array`; kiểm tra thêm trong `after()`: số serial = số lượng với biến thể `track_serial`, serial chưa tồn tại |
| `AdjustStockRequest` | `variant_id: required,exists`; `delta: required,integer,not_in:0`; `reason: required,max:255` |
| `UpdateOrderStatusRequest` | `status: required, Rule::enum(OrderStatus::class)`; `note: nullable,max:255`; quyền: `cancelled` cần `order.cancel`, còn lại cần `order.process` |
| `AssignSerialsRequest` | `serials: required,array`; `serials.{order_item_id}.*: exists:product_serials,serial_no` và serial phải `in_stock`, đúng biến thể |

Thông báo lỗi tiếng Việt đặt trong `lang/vi/validation.php`, `APP_LOCALE=vi`. Tên trường hiển thị khai báo trong mảng `attributes` (ví dụ `'phone' => 'số điện thoại'`).

## 3. Exceptions (`app/Exceptions`)

| Exception | Khi nào | Hiển thị |
| --- | --- | --- |
| `EmptyCartException` | Đặt hàng khi giỏ rỗng | Về giỏ: "Giỏ hàng trống" |
| `OutOfStockException` | Không đủ hàng khi thêm giỏ hoặc đặt hàng | "Sản phẩm X chỉ còn N" |
| `ProductUnavailableException` | Sản phẩm bị ẩn, xóa, chưa có giá | "Sản phẩm không còn bán" |
| `PaymentMethodNotAllowedException` | Đơn vượt hạn mức MoMo | "Vui lòng chọn COD" |
| `InvalidOrderTransitionException` | Chuyển trạng thái sai luật | Thông báo lỗi trên trang đơn |
| `MomoException` | Lỗi gọi API MoMo | "Không kết nối được MoMo, thử lại" |

## 4. Jobs và lịch chạy

| Job / Lệnh | Lịch | Việc làm |
| --- | --- | --- |
| `CancelExpiredOrders` | mỗi phút | Lấy đơn `awaiting_payment` có `expires_at < now()`. Với mỗi đơn: gọi `MomoService::query()` cho payment `pending` mới nhất; nếu `resultCode = 0` thì `applyResult()`; ngược lại `OrderService::changeStatus(..., Cancelled, null, 'Quá hạn thanh toán')` |
| `SendOrderConfirmationMail` | khi đơn sang `pending` | Gửi email xác nhận đơn (giai đoạn sau, có thể dùng `MAIL_MAILER=log` khi phát triển) |

```php
// routes/console.php
Schedule::job(new CancelExpiredOrders)->everyMinute()->withoutOverlapping();
```

Trên Windows/XAMPP chạy `php artisan schedule:work` trong một cửa sổ terminal riêng khi phát triển.

## 5. View Composer

Trong `AppServiceProvider`: chia sẻ số món trong giỏ và danh mục cho layout.

```php
View::composer('layouts.shop', function ($view) {
    $view->with('cartCount', auth()->check() ? app(CartService::class)->count(auth()->user()) : 0);
    $view->with('menuCategories', Cache::remember('menu_categories', 600,
        fn () => Category::whereNull('parent_id')->with('children')->orderBy('sort_order')->get()));
});
```
