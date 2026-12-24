<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleCode;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        $staffMembers = User::whereIn('role', ['staff', 'manager'])->orderBy('role')->latest('id')->get();
        $staffPermissions = RoleCode::Staff->permissions();
        $managerPermissions = RoleCode::Manager->permissions();

        return view('admin.staff.index', compact('staffMembers', 'staffPermissions', 'managerPermissions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone'     => ['required', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/', 'unique:users,phone'],
            'role'      => ['required', 'in:staff,manager'],
            'password'  => ['required', 'string', 'min:8'],
        ]);

        $user = new User([
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'],
            'password'  => $data['password'],
            'status'    => 1,
        ]);
        $user->role = RoleCode::from($data['role']);
        $user->save();

        return back()->with('success', 'Đã tạo tài khoản nhân sự mới.');
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'email'     => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'     => ['required', 'regex:/^0(3|5|7|8|9)[0-9]{8}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'role'      => ['required', 'in:staff,manager'],
            'status'    => ['required', 'in:0,1'],
            'password'  => ['nullable', 'string', 'min:8'],
        ]);

        if ((int) $user->id === (int) $request->user()->id) {
            if ($data['role'] !== $user->roleCode() || (int) $data['status'] === 0) {
                return back()->withErrors(['staff' => 'Bạn không thể tự hạ vai trò hoặc tự khóa tài khoản của chính mình.']);
            }
        }

        $user->fill([
            'full_name' => $data['full_name'],
            'email'     => $data['email'],
            'phone'     => $data['phone'],
            'status'    => (int) $data['status'],
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->role = RoleCode::from($data['role']);
        $user->save();

        return back()->with('success', 'Đã cập nhật tài khoản nhân sự.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($user->isStaff(), 404);

        if ((int) $user->id === (int) $request->user()->id) {
            return back()->withErrors(['staff' => 'Không thể xóa tài khoản đang đăng nhập.']);
        }

        if ($user->orders()->exists()) {
            $user->update(['status' => 0]);
            return back()->with('success', 'Tài khoản có dữ liệu liên quan nên đã được chuyển sang trạng thái Khóa.');
        }

        $user->delete();

        return back()->with('success', 'Đã xóa tài khoản nhân sự.');
    }
}
