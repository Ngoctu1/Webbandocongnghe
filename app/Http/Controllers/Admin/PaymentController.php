<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with('order.user')->latest('id');

        if ($request->filled('method')) {
            $query->where('method', $request->input('method'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('q')) {
            $kw = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($kw) {
                $sub->where('gateway_order_id', 'like', "%{$kw}%")
                    ->orWhere('transaction_id', 'like', "%{$kw}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('code', 'like', "%{$kw}%"));
            });
        }

        $payments = $query->paginate(20)->withQueryString();

        return view('admin.payments.index', compact('payments'));
    }
}
