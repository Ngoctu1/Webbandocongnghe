<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = User::where('role', 'customer')
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('payment_status', 'paid')], 'total')
            ->latest('id');

        if ($request->filled('q')) {
            $kw = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($kw) {
                $sub->where('full_name', 'like', "%{$kw}%")
                    ->orWhere('email', 'like', "%{$kw}%")
                    ->orWhere('phone', 'like', "%{$kw}%");
            });
        }

        $customers = $query->paginate(20)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(User $user)
    {
        abort_unless($user->hasRole('customer'), 404);
        $orders = $user->orders()->with('items')->latest('id')->paginate(10);

        return view('admin.customers.show', compact('user', 'orders'));
    }

    public function toggleStatus(User $user)
    {
        abort_unless($user->hasRole('customer'), 404);
        $newStatus = (int) $user->status === 1 ? 0 : 1;
        $user->update(['status' => $newStatus]);

        return back()->with('success', $newStatus === 1 ? 'Đã mở khóa tài khoản khách hàng.' : 'Đã khóa tài khoản khách hàng.');
    }
}
