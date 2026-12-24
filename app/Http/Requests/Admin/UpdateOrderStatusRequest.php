<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if ($this->input('status') === OrderStatus::Cancelled->value) {
            return $user->hasPermission('order.cancel');
        }

        return $user->hasPermission('order.process');
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note'   => ['nullable', 'string', 'max:255'],
        ];
    }
}
