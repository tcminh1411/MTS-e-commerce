<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminSort;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $extra = request()->validate([
            'stock_state' => ['nullable', 'string', 'in:out,low,ok'],
        ]);

        $columnMap = [
            1 => fn () => \App\Models\ProductVariant::query()->select('product_variants.sku')->whereColumn('product_variants.id', 'inventories.product_variant_id'),
            3 => fn () => \App\Models\Product::query()
                ->select('products.name')
                ->join('product_variants', 'product_variants.product_id', '=', 'products.id')
                ->whereColumn('product_variants.id', 'inventories.product_variant_id'),
            4 => 'quantity',
        ];

        $warehouseId = $request->input('warehouse_id');
        $keyword = trim((string) $request->input('q'));

        $warehouses = Warehouse::orderBy('id')->get();

        $inventories = Inventory::query()
            ->with(['warehouse', 'variant.product.images', 'variant.attributeValues.attribute'])
            ->whereHas('variant.product')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($keyword !== '', function ($q) use ($keyword) {
                $q->whereHas('variant', function ($sub) use ($keyword) {
                    $sub->where('sku', 'like', "%{$keyword}%")
                        ->orWhere('name', 'like', "%{$keyword}%")
                        ->orWhereHas('product', function ($p) use ($keyword) {
                            $p->where('name', 'like', "%{$keyword}%");
                        });
                });
            })
            ->orderBy('warehouse_id')->orderBy('id')
            ->when(($extra['stock_state'] ?? null) === 'out', fn ($q) => $q->where('quantity', '<=', 0))
            ->when(($extra['stock_state'] ?? null) === 'low', fn ($q) => $q
                ->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'low_stock_threshold'))
            ->when(($extra['stock_state'] ?? null) === 'ok', fn ($q) => $q->where('quantity', '>', 0)->whereColumn('quantity', '>', 'low_stock_threshold'))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap, defaultHasKey: true))->paginate(20)
            ->withQueryString();

        return view('admin.inventories.index', compact('inventories', 'warehouses', 'warehouseId', 'keyword'));
    }

    public function create()
    {
        $stockMap = Inventory::select('product_variant_id', 'warehouse_id', 'quantity')
            ->get()
            ->groupBy('product_variant_id')
            ->map(function ($rows) {
                $map = [];
                foreach ($rows as $r) {
                    $map[$r->warehouse_id] = (int) $r->quantity;
                }

                return $map;
            })
            ->toArray();

        $products = Product::with('variants')->orderBy('id', 'desc')->get()->map(function ($p) use ($stockMap) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'variants' => $p->variants->map(function ($v) use ($stockMap) {
                    return [
                        'id' => $v->id,
                        'name' => $v->name,
                        'sku' => $v->sku,
                        'stocks' => $stockMap[$v->id] ?? [],
                    ];
                }),
            ];
        });

        return view('admin.inventories.create', [
            'products' => $products,
            'warehouses' => Warehouse::all(),
            'selectedWarehouseId' => old('warehouse_id'),
        ]);
    }

    public function store(Request $request, InventoryService $inventoryService)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'type' => ['required', 'in:in,out,adjust'],
            'note' => ['nullable', 'string', 'max:500'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['required', 'exists:product_variants,id'],
            'variants.*.quantity' => ['required', 'integer', 'min:0'],
        ], [
            'warehouse_id.required' => 'Vui lòng chọn kho.',
            'variants.required' => 'Vui lòng chọn ít nhất một biến thể.',
            'variants.*.quantity.required' => 'Vui lòng nhập số lượng cho biến thể đã chọn.',
        ]);

        if (count($data['variants']) > 1) {
            abort_unless($request->user()->can('inventory.bulk'), 403);
        }

        DB::transaction(function () use ($data, $inventoryService) {
            foreach ($data['variants'] as $variant) {
                $inventoryService->adjust(
                    (int) $data['warehouse_id'],
                    (int) $variant['id'],
                    $data['type'],
                    (int) $variant['quantity'],
                    $data['note'] ?? null,
                );
            }
        });

        return redirect()
            ->route('admin.inventories.index', ['warehouse_id' => $data['warehouse_id']])
            ->with('success', 'Đã cập nhật tồn kho hàng loạt thành công.');
    }
}
