<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Support\AdminSort;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $extra = request()->validate([
            'stock_state' => ['nullable', 'string', 'in:out,low,ok'],
        ]);

        $columnMap = [
            1 => fn () => ProductVariant::query()->select('product_variants.sku')->whereColumn('product_variants.id', 'inventories.product_variant_id'),
            3 => fn () => Product::query()
                ->select('products.name')
                ->join('product_variants', 'product_variants.product_id', '=', 'products.id')
                ->whereColumn('product_variants.id', 'inventories.product_variant_id'),
            4 => 'quantity',
        ];

        $warehouseId = $request->input('warehouse_id');
        $keyword = trim((string) $request->input('q'));

        $warehouses = Warehouse::orderBy('id')->get();

        $inventories = Inventory::query()
            ->withReservedQuantity()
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
        $stockMap = Inventory::select('product_variant_id', 'warehouse_id', 'quantity')->withReservedQuantity()
            ->get()
            ->groupBy('product_variant_id')
            ->map(function ($rows) {
                $map = [];
                foreach ($rows as $r) {
                    $map['stock'][$r->warehouse_id] = (int) $r->quantity;
                    $map['held'][$r->warehouse_id] = (int) $r->reserved_quantity;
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
                        'stocks' => $stockMap[$v->id]['stock'] ?? [],
                        'held' => $stockMap[$v->id]['held'] ?? [],
                    ];
                }),
            ];
        });

        return view('admin.inventories.create', [
            'products' => $products,
            'warehouses' => Warehouse::where('is_active', true)->get(),
            'selectedWarehouseId' => old('warehouse_id'),
        ]);
    }

    public function store(Request $request, InventoryService $inventoryService)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'type' => ['required', 'in:in,out,adjust'],
            'request_id' => ['required', 'uuid'],
            'note' => ['required', 'string', 'max:500'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'variants.*.quantity' => ['required', 'integer', $request->input('type') === 'adjust' ? 'min:0' : 'min:1', 'max:2147483647'],
        ], [
            'note.required' => 'Vui lòng nhập lý do thay đổi tồn kho.',
            'request_id.required' => 'Thiếu mã yêu cầu, vui lòng tải lại trang.',
            'request_id.uuid' => 'Mã yêu cầu không hợp lệ.',
            'variants.*.id.distinct' => 'Không được chọn trùng biến thể.',
            'variants.*.quantity.min' => 'Số lượng không hợp lệ. Chỉ kiểm kê mới được đặt tồn bằng 0.',
            'variants.*.quantity.integer' => 'Số lượng phải là số nguyên.',
            'warehouse_id.integer' => 'Mã kho không hợp lệ.',
            'warehouse_id.exists' => 'Không tìm thấy kho.',
            'type.in' => 'Loại thao tác không hợp lệ.',
            'type.required' => 'Vui lòng chọn loại thao tác.',
            'note.max' => 'Lý do không quá 500 ký tự.',
            'variants.*.id.exists' => 'Biến thể không tồn tại.',
            'variants.*.quantity.max' => 'Số lượng vượt giới hạn tồn kho.',
            'warehouse_id.required' => 'Vui lòng chọn kho.',
            'variants.required' => 'Vui lòng chọn ít nhất một biến thể.',
            'variants.*.quantity.required' => 'Vui lòng nhập số lượng cho biến thể đã chọn.',
        ]);

        if (count($data['variants']) > 1) {
            abort_unless($request->user()->can('inventory.bulk'), 403);
        }

        $inventoryService->adjustBatch((int) $data['warehouse_id'], $data['variants'], $data['type'], $data['note'], $data['request_id']);

        return redirect()
            ->route('admin.inventories.index', ['warehouse_id' => $data['warehouse_id']])
            ->with('success', 'Đã cập nhật tồn kho hàng loạt thành công.');
    }
}
