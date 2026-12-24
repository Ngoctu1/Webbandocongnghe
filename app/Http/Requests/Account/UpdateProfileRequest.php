<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($userId)],
            'phone'     => ['required', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/', Rule::unique('users', 'phone')->ignore($userId)],
        ];
    }
}
