<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\AddressRequest;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Đã cập nhật thông tin tài khoản.');
    }

    public function updateAddress(AddressRequest $request)
    {
        $request->user()->update([
            'default_address' => Arr::only($request->validated(), ['receiver_name', 'phone', 'province', 'ward', 'street']),
        ]);

        return back()->with('success', 'Đã lưu địa chỉ nhận hàng mặc định.');
    }

    public function updatePassword(UpdatePasswordRequest $request)
    {
        $request->user()->update([
            'password' => $request->input('password'),
        ]);

        return back()->with('success', 'Đổi mật khẩu thành công.');
    }
}
