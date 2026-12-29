<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Warehouse;
use App\Support\AdminSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseController extends Controller
{
    /**
     * Danh sách kho + search theo name/code.
     */
    public function index(Request $request)
    {
        $extra = request()->validate([
            'active_state' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        $columnMap = [
            1 => 'name',
            4 => 'products_count',
        ];

        $keyword = trim((string) $request->input('q'));

        $warehouses = Warehouse::query()
            ->addSelect([
                'has_reservations' => DB::table('stock_reservations')->selectRaw('1')
                    ->whereColumn('warehouse_id', 'warehouses.id')->limit(1),
                'products_count' => Product::query()
                    ->selectRaw('COUNT(DISTINCT products.id)')
                    ->join('product_variants', 'product_variants.product_id', '=', 'products.id')
                    ->join('inventories', 'inventories.product_variant_id', '=', 'product_variants.id')
                    ->whereColumn('inventories.warehouse_id', 'warehouses.id'),
            ])
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('code', 'like', "%{$keyword}%");
                });
            })
            ->withCount('inventories')
            ->withExists(['receipts', 'movements', 'inventories as has_stock' => fn ($q) => $q->where('quantity', '!=', 0)])
            ->orderBy('id')
            ->when(isset($extra['active_state']), fn ($q) => $q->where('is_active', $extra['active_state'] === 'active'))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap, defaultHasKey: true))->paginate(15)
            ->withQueryString();

        return view('admin.warehouses.index', compact('warehouses', 'keyword'));
    }

    /**
     * Form thêm kho mới.
     */
    public function create()
    {
        return view('admin.warehouses.create');
    }

    /**
     * Lưu kho mới.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'unique:warehouses,code'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập tên kho.',
            'name.max' => 'Tên kho tối đa 100 ký tự.',
            'code.required' => 'Vui lòng nhập mã kho.',
            'code.max' => 'Mã kho tối đa 30 ký tự.',
            'code.unique' => 'Mã kho đã tồn tại.',
            'phone.max' => 'Số điện thoại tối đa 30 ký tự.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        Warehouse::create($data);

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Đã thêm kho "'.$data['name'].'".');
    }

    /**
     * Form sửa kho.
     */
    public function edit(Warehouse $warehouse)
    {
        return view('admin.warehouses.edit', compact('warehouse'));
    }

    /**
     * Cập nhật kho.
     */
    public function update(Request $request, Warehouse $warehouse)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', 'unique:warehouses,code,'.$warehouse->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập tên kho.',
            'name.max' => 'Tên kho tối đa 100 ký tự.',
            'code.required' => 'Vui lòng nhập mã kho.',
            'code.max' => 'Mã kho tối đa 30 ký tự.',
            'code.unique' => 'Mã kho đã tồn tại.',
            'phone.max' => 'Số điện thoại tối đa 30 ký tự.',
        ]);

        $data['is_active'] = $request->boolean('is_active', false);

        DB::transaction(function () use ($warehouse, $data) {
            $warehouse = Warehouse::lockForUpdate()->findOrFail($warehouse->id);
            if ($warehouse->is_active && ! $data['is_active'] && ! $warehouse->canDeactivate()) {
                throw ValidationException::withMessages(['is_active' => 'Kho còn tồn, phiếu nháp hoặc đơn hàng chưa xử lý xong.']);
            }
            $warehouse->update($data);
        }, 3);

        return redirect()
            ->route('admin.warehouses.index')
            ->with('success', 'Đã cập nhật kho "'.$warehouse->name.'".');
    }

    public function destroy(Warehouse $warehouse)
    {
        return DB::transaction(function () use ($warehouse) {
            $warehouse = Warehouse::lockForUpdate()->findOrFail($warehouse->id);
            $redirect = redirect()->route('admin.warehouses.index');
            if ($warehouse->inventories()->where('quantity', '!=', 0)->exists()
                || $warehouse->hasReservations() || $warehouse->movements()->exists() || $warehouse->receipts()->exists()) {
                return $redirect->with('error', 'Không thể xóa kho còn tồn hàng, phiếu nhập, lịch sử giữ hàng hoặc biến động kho.');
            }
            $warehouse->delete();

            return $redirect->with('success', 'Đã xóa kho '.$warehouse->name.'.');
        }, 3);
    }
}
