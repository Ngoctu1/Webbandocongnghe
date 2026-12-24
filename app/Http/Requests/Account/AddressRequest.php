<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'receiver_name' => ['required', 'string', 'max:150'],
            'phone'         => ['required', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/'],
            'province'      => ['required', 'string', 'max:100'],
            'ward'          => ['required', 'string', 'max:100'],
            'street'        => ['required', 'string', 'max:255'],
            'is_default'    => ['nullable', 'boolean'],
        ];
    }
}
