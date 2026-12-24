<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('orders')->select('id', 'status', 'payment_status', 'status_history')
            ->orderBy('id')->chunkById(200, function ($orders) {
                foreach ($orders as $order) {
                    $map = [
                        'packing' => 'confirmed',
                        'delivered' => $order->payment_status === 'paid' && in_array($order->status, ['delivered', 'completed'], true)
                            ? 'completed' : 'shipping',
                    ];
                    $status = $map[$order->status] ?? $order->status;
                    $history = $order->status_history === null ? null : json_decode($order->status_history, true);
                    $original = $history;
                    if (is_array($history)) {
                        foreach ($history as &$entry) {
                            if (! is_array($entry)) {
                                continue;
                            }
                            foreach (['from', 'to'] as $key) {
                                if (isset($entry[$key], $map[$entry[$key]])) {
                                    $entry[$key] = $map[$entry[$key]];
                                }
                            }
                        }
                        unset($entry);
                        $history = array_values(array_filter($history, fn ($entry) =>
                            ! is_array($entry) || ! isset($entry['from'], $entry['to']) || $entry['from'] !== $entry['to']
                        ));
                    }
                    $updates = [];
                    if ($status !== $order->status) {
                        $updates['status'] = $status;
                    }
                    if ($history !== $original) {
                        $updates['status_history'] = json_encode($history, JSON_UNESCAPED_UNICODE);
                    }
                    if ($updates !== []) {
                        DB::table('orders')->where('id', $order->id)->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        // Các trạng thái đã gộp không thể tách lại một cách chính xác.
    }
};
