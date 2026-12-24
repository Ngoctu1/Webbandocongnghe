<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request)
    {
        $user = new User($request->safe()->only(['full_name', 'email', 'phone', 'password']));
        $user->role = RoleCode::Customer;
        $user->status = 1;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Đăng ký tài khoản thành công!');
    }
}
