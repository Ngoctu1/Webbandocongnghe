<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\MomoException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class MomoService
{
    public function __construct(
        private OrderService $orders,
    ) {}

    public static function isSimulated(): bool
    {
        $configured = config('services.momo.simulated');

        return $configured === null
            ? app()->environment(['local', 'testing'])
            : (bool) $configured;
    }

    public function createPayment(Order $order): string
    {
        $c = config('services.momo');
        $suffix = now()->timestamp.'-'.random_int(100, 999);

        $payment = $order->payments()->create([
            'method'           => PaymentMethod::Momo,
            'amount'           => $order->total,
            'status'           => PaymentRecordStatus::Pending,
            'gateway_order_id' => $order->code.'-'.$suffix,
            'request_id'       => (string) Str::uuid(),
        ]);

        $redirectUrl = ! empty($c['redirect_url']) ? $c['redirect_url'] : route('momo.return');
        $ipnUrl = ! empty($c['ipn_url']) ? $c['ipn_url'] : route('momo.ipn');

        $body = [
            'partnerCode' => (string) $c['partner_code'],
            'accessKey'   => (string) $c['access_key'],
            'requestId'   => (string) $payment->request_id,
            'amount'      => (string) (int) $order->total,
            'orderId'     => (string) $payment->gateway_order_id,
            'orderInfo'   => 'Thanh toan don hang '.$order->code,
            'redirectUrl' => $redirectUrl,
            'ipnUrl'      => $ipnUrl,
            'requestType' => (string) ($c['request_type'] ?? 'captureWallet'),
            'extraData'   => '',
            'lang'        => 'vi',
        ];

        $body['signature'] = $this->sign([
            'accessKey'   => $body['accessKey'],
            'amount'      => $body['amount'],
            'extraData'   => $body['extraData'],
            'ipnUrl'      => $body['ipnUrl'],
            'orderId'     => $body['orderId'],
            'orderInfo'   => $body['orderInfo'],
            'partnerCode' => $body['partnerCode'],
            'redirectUrl' => $body['redirectUrl'],
            'requestId'   => $body['requestId'],
            'requestType' => $body['requestType'],
        ]);

        try {
            $response = Http::timeout(20)
                ->withoutVerifying()
                ->post(rtrim((string) $c['endpoint'], '/').'/v2/gateway/api/create', $body);
            $res = $response->json() ?? [];
        } catch (Throwable $e) {
            $payment->update([
                'status'  => PaymentRecordStatus::Failed,
                'message' => $e->getMessage(),
            ]);
            throw new MomoException('Không kết nối được MoMo.', previous: $e);
        }

        if (($res['resultCode'] ?? -1) !== 0 || empty($res['payUrl'])) {
            $payment->update([
                'status'       => PaymentRecordStatus::Failed,
                'result_code'  => isset($res['resultCode']) ? (int) $res['resultCode'] : null,
                'message'      => $res['message'] ?? 'MoMo từ chối yêu cầu',
                'raw_response' => $res,
            ]);
            throw new MomoException($res['message'] ?? 'MoMo từ chối yêu cầu thanh toán.');
        }

        $payment->update([
            'pay_url'      => $res['payUrl'],
            'result_code'  => 0,
            'raw_response' => $res,
        ]);

        return $res['payUrl'];
    }

    public function handleResult(array $data): ?Payment
    {
        if (! $this->verifyCallbackSignature($data)) {
            Log::warning('MoMo callback: sai chữ ký', $data);
            return null;
        }

        return $this->applyResult($data);
    }

    public function verifyCallbackSignature(array $data): bool
    {
        if (empty($data['signature'])) {
            return false;
        }

        $expected = $this->buildCallbackSignature($data);

        return hash_equals($expected, (string) $data['signature']);
    }

    public function buildCallbackSignature(array $data): string
    {
        $fields = [
            'accessKey'    => (string) config('services.momo.access_key'),
            'amount'       => (string) ($data['amount'] ?? ''),
            'extraData'    => (string) ($data['extraData'] ?? ''),
            'message'      => (string) ($data['message'] ?? ''),
            'orderId'      => (string) ($data['orderId'] ?? ''),
            'orderInfo'    => (string) ($data['orderInfo'] ?? ''),
            'orderType'    => (string) ($data['orderType'] ?? ''),
            'partnerCode'  => (string) ($data['partnerCode'] ?? ''),
            'payType'      => (string) ($data['payType'] ?? ''),
            'requestId'    => (string) ($data['requestId'] ?? ''),
            'responseTime' => (string) ($data['responseTime'] ?? ''),
            'resultCode'   => (string) ($data['resultCode'] ?? ''),
            'transId'      => (string) ($data['transId'] ?? ''),
        ];

        return $this->sign($fields);
    }

    public function query(Payment $payment): array
    {
        $c = config('services.momo');
        $body = [
            'partnerCode' => (string) $c['partner_code'],
            'accessKey'   => (string) $c['access_key'],
            'requestId'   => (string) Str::uuid(),
            'orderId'     => (string) $payment->gateway_order_id,
            'lang'        => 'vi',
        ];
        $body['signature'] = $this->sign(Arr::only($body, ['accessKey', 'orderId', 'partnerCode', 'requestId']));

        return Http::timeout(20)
            ->withoutVerifying()
            ->post(rtrim((string) $c['endpoint'], '/').'/v2/gateway/api/query', $body)
            ->json() ?? [];
    }

    public function applyResult(array $data): ?Payment
    {
        return DB::transaction(function () use ($data) {
            $gatewayOrderId = (string) ($data['orderId'] ?? '');
            if ($gatewayOrderId === '') {
                return null;
            }

            $payment = Payment::where('gateway_order_id', $gatewayOrderId)->lockForUpdate()->first();
            if (! $payment) {
                return null;
            }

            if ($payment->status === PaymentRecordStatus::Success) {
                return $payment;
            }

            if ((int) ($data['amount'] ?? -1) !== (int) $payment->amount) {
                Log::error('MoMo callback: lệch số tiền', $data);
                return null;
            }

            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            if (in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned], true)
                || $order->payment_status === PaymentStatus::Refunded) {
                Log::warning('MoMo trả kết quả cho đơn đã hủy hoặc hoàn trả', ['order_id' => $order->id]);
                return null;
            }
            $resultCode = (int) ($data['resultCode'] ?? -1);

            if ($resultCode === 0) {
                $payment->update([
                    'status'         => PaymentRecordStatus::Success,
                    'transaction_id' => ! empty($data['transId']) ? (string) $data['transId'] : (string) Str::uuid(),
                    'result_code'    => 0,
                    'message'        => $data['message'] ?? 'Thành công',
                    'raw_response'   => $data,
                    'paid_at'        => now(),
                ]);

                $order->update(['payment_status' => PaymentStatus::Paid]);

                if ($order->status === OrderStatus::AwaitingPayment) {
                    $this->orders->changeStatus($order, OrderStatus::Pending, null, 'Thanh toán MoMo thành công (Mã GD: '.$payment->transaction_id.')');
                } else {
                    Log::warning("MoMo: đơn {$order->code} ở trạng thái {$order->status->value} nhưng nhận được tiền");
                }
            } else {
                $payment->update([
                    'status'       => PaymentRecordStatus::Failed,
                    'result_code'  => $resultCode,
                    'message'      => $data['message'] ?? 'Giao dịch thất bại hoặc đã hủy',
                    'raw_response' => $data,
                ]);
            }

            return $payment->fresh('order');
        });
    }

    /** Tạo URL giả lập callback đã ký chuẩn HMAC-SHA256 (chỉ dùng cho môi trường local/testing) */
    public function buildSimulatedReturnUrl(Payment $payment, int $resultCode = 0): string
    {
        $c = config('services.momo');
        $payload = [
            'partnerCode'  => (string) $c['partner_code'],
            'orderId'      => (string) $payment->gateway_order_id,
            'requestId'    => (string) ($payment->request_id ?: Str::uuid()),
            'amount'       => (string) (int) $payment->amount,
            'orderInfo'    => 'Thanh toan don hang '.$payment->order->code,
            'orderType'    => 'momo_wallet',
            'transId'      => $resultCode === 0 ? (string) random_int(4000000000, 4999999999) : '0',
            'resultCode'   => (string) $resultCode,
            'message'      => $resultCode === 0 ? 'Giao dịch thành công.' : 'Giao dịch bị từ chối bởi người dùng.',
            'payType'      => 'qr',
            'responseTime' => (string) (now()->timestamp * 1000),
            'extraData'    => '',
        ];
        $payload['signature'] = $this->buildCallbackSignature($payload);

        return route('momo.return', $payload);
    }

    public function sign(array $fields): string
    {
        ksort($fields);
        $pairs = [];
        foreach ($fields as $k => $v) {
            $pairs[] = "{$k}={$v}";
        }
        $raw = implode('&', $pairs);

        return hash_hmac('sha256', $raw, (string) config('services.momo.secret_key'));
    }
}
