<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;

class CartItemPolicy
{
    public function update(User $user, CartItem $item): bool
    {
        return (int) $item->user_id === (int) $user->id;
    }

    public function delete(User $user, CartItem $item): bool
    {
        return (int) $item->user_id === (int) $user->id;
    }
}
