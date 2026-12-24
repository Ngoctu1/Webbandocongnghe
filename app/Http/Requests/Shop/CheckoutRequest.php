<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receiver_name'  => ['required', 'string', 'max:150'],
            'phone'          => ['required', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/'],
            'province'       => ['required', 'string', 'max:100'],
            'ward'           => ['required', 'string', 'max:100'],
            'street'         => ['required', 'string', 'max:255'],
            'note'           => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod,momo'],
            'save_address'   => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Số điện thoại nhận hàng phải gồm 10 chữ số (03, 05, 07, 08, 09).',
        ];
    }
}
