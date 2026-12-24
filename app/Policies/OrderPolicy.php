<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id || $user->hasPermission('order.view');
    }

    public function cancel(User $user, Order $order): bool
    {
        if ((int) $order->user_id === (int) $user->id && $order->status->customerCancellable()) {
            return true;
        }

        return $user->hasPermission('order.cancel')
            && $order->status->canTransitionTo(OrderStatus::Cancelled);
    }

    public function pay(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->id && $order->canPayWithMomo();
    }
}
