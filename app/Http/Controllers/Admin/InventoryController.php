<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustStockRequest;
use App\Http\Requests\Admin\ReceiveStockRequest;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class InventoryController extends Controller
{
    public function __construct(
        private InventoryService $inventory,
    ) {}

    public function index(Request $request)
    {
        $query = ProductVariant::with('product')->orderBy('product_id');

        if ($request->filled('q')) {
            $kw = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($kw) {
                $sub->where('sku', 'like', "%{$kw}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$kw}%"));
            });
        }

        if ($request->input('filter') === 'low') {
            $query->whereRaw('on_hand <= reserved + 5');
        } elseif ($request->input('filter') === 'out') {
            $query->whereRaw('on_hand <= reserved');
        }

        $variants = $query->paginate(25)->withQueryString();
        $allVariants = ProductVariant::with('product')->orderBy('sku')->get();

        return view('admin.inventory.index', compact('variants', 'allVariants'));
    }

    public function receive(ReceiveStockRequest $request)
    {
        $unitCost = null;
        if ($request->user()->hasPermission('product.cost_view') && $request->filled('unit_cost')) {
            $unitCost = (int) $request->input('unit_cost');
        }

        $this->inventory->receive(
            (int) $request->input('variant_id'),
            (int) $request->input('quantity'),
            $unitCost
        );

        return back()->with('success', 'Nhập kho thành công!');
    }

    public function adjust(AdjustStockRequest $request)
    {
        try {
            $this->inventory->adjust(
                (int) $request->input('variant_id'),
                (int) $request->input('delta')
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['delta' => $e->getMessage()]);
        }

        return back()->with('success', 'Đã điều chỉnh tồn kho.');
    }
}
