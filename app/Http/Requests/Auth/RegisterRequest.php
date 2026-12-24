<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone'     => ['required', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/', 'unique:users,phone'],
            'password'  => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex'        => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'email.unique'       => 'Email đã được sử dụng.',
            'phone.unique'       => 'Số điện thoại đã được sử dụng.',
            'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
        ];
    }
}
