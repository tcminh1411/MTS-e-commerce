<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportReceiptRequest;
use App\Models\ImportReceipt;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\ImportReceiptService;
use App\Support\AdminSort;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Xử lý phiếu nhập kho. */
class ImportReceiptController extends Controller
{
    public function __construct(private ImportReceiptService $service) {}

    public function index(Request $request)
    {
        $extra = request()->validate([
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when(request()->filled('date_from'), 'after_or_equal:date_from')],
        ]);

        $columnMap = [
            0 => 'code',
            3 => 'total',
            5 => 'created_at',
        ];

        $query = ImportReceipt::with(['supplier:id,name', 'warehouse:id,name', 'creator:id,full_name'])
            ->withCount('details');

        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('code', 'like', "%{$q}%")
                    ->orWhere('invoice_number', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('supplier')) {
            $query->where('supplier_id', $request->input('supplier'));
        }

        $receipts = $query
            ->when(isset($extra['warehouse_id']), fn ($q) => $q->where('warehouse_id', $extra['warehouse_id']))
            ->when(isset($extra['date_from']), fn ($q) => $q->where('created_at', '>=', $extra['date_from'].' 00:00:00'))
            ->when(isset($extra['date_to']), fn ($q) => $q->where('created_at', '<', CarbonImmutable::parse($extra['date_to'])->addDay()->startOfDay()))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap))
            ->paginate(15)->withQueryString();
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        $warehouseOptions = Warehouse::query()->orderBy('name')->pluck('name', 'id')->all();

        return view('admin.import_receipts.index', compact('warehouseOptions', 'receipts', 'suppliers'));
    }

    public function create()
    {
        return view('admin.import_receipts.create', [
            'receipt' => null,
            ...$this->formData(),
        ]);
    }

    public function store(ImportReceiptRequest $request)
    {
        $receipt = $this->service->create($request->normalized(), Auth::user());

        notifyAdmins(
            'Phiếu nhập mới',
            'Phiếu nhập #'.$receipt->id.' vừa được tạo',
            route('admin.import_receipts.show', $receipt),
            'import-receipt.view',
        );

        return redirect()
            ->route('admin.import_receipts.edit', $receipt)
            ->with('success', 'Đã tạo phiếu '.$receipt->code.'. Nhấn "Xác nhận nhập kho" để cộng tồn.');
    }

    public function edit(ImportReceipt $import_receipt)
    {
        if (! $import_receipt->isDraft()) {
            return redirect()->route('admin.import_receipts.show', $import_receipt)->with('error', 'Chỉ được sửa phiếu nháp.');
        }
        $import_receipt->load('details.variant.product');

        $initialDetails = $import_receipt->details->map(function ($d) {
            return [
                'product_variant_id' => (int) $d->product_variant_id,
                'product_name' => $d->product_name ?: ($d->variant?->product?->name ?? 'Sản phẩm'),
                'variant_name' => $d->variant?->name ?? '',
                'sku' => $d->sku ?: ($d->variant?->sku ?? ''),
                'quantity' => (int) $d->quantity,
                'unit_cost' => (int) $d->unit_cost,
                'discount_amount' => (int) $d->discount_amount,
                'tax_rate' => $d->tax_rate === null ? '' : (string) $d->tax_rate,
            ];
        })->values();

        return view('admin.import_receipts.edit', [
            'receipt' => $import_receipt,
            'initialDetails' => $initialDetails,
            ...$this->formData(),
        ]);
    }

    public function update(ImportReceiptRequest $request, ImportReceipt $import_receipt)
    {
        $this->service->update($import_receipt, $request->normalized());

        $redirect = redirect()->route('admin.import_receipts.edit', $import_receipt);

        // Nếu lưu phát sinh từ luồng "Xác nhận nhập kho", sau khi lưu tự mở modal xác nhận
        if ($request->boolean('then_confirm')) {
            $redirect->with('open_confirm', true);
        }

        return $redirect->with('success', 'Đã cập nhật phiếu '.$import_receipt->code.'.');
    }

    public function destroy(ImportReceipt $import_receipt)
    {
        $code = $import_receipt->code;
        $this->service->delete($import_receipt);

        return redirect()
            ->route('admin.import_receipts.index')
            ->with('success', 'Đã xoá phiếu '.$code.'.');
    }

    public function confirm(ImportReceipt $import_receipt)
    {
        $this->service->confirm($import_receipt, Auth::user());

        notifyAdmins(
            'Phiếu nhập đã xác nhận',
            'Phiếu nhập #'.$import_receipt->id.' vừa được xác nhận',
            route('admin.import_receipts.show', $import_receipt),
            'import-receipt.view',
        );

        return redirect()
            ->route('admin.import_receipts.show', $import_receipt)
            ->with('success', 'Đã xác nhận phiếu '.$import_receipt->code.' và cộng tồn kho.');
    }

    public function cancel(Request $request, ImportReceipt $import_receipt)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], ['reason.required' => 'Vui lòng nhập lý do hủy phiếu.', 'reason.max' => 'Lý do hủy không quá 1000 ký tự.']);

        $this->service->cancel($import_receipt, Auth::user(), $data['reason']);

        return redirect()
            ->route('admin.import_receipts.show', $import_receipt)
            ->with('success', 'Đã hủy phiếu '.$import_receipt->code.' và đảo tồn kho.');
    }

    public function show(ImportReceipt $import_receipt)
    {
        $import_receipt->load([
            'details.variant.product',
            'supplier',
            'warehouse',
            'creator:id,full_name',
            'confirmer:id,full_name',
        ]);

        return view('admin.import_receipts.show', [
            'receipt' => $import_receipt,
            'canCancel' => auth()->user()->can('import-receipt.cancel') && $this->service->canCancel($import_receipt),
        ]);
    }

    /**
     * Data dùng chung cho create/edit: danh sách supplier, kho, variant.
     */
    private function formData(): array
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

        $products = Product::with(['variants' => function ($q) {
            $q->orderBy('sku')->select(['id', 'product_id', 'sku', 'name', 'cost_price']);
        }])
            ->orderBy('name')
            ->get(['id', 'name', 'cost_price'])
            ->map(function ($p) use ($stockMap) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'variants' => $p->variants->map(fn ($v) => [
                        'id' => $v->id,
                        'sku' => $v->sku,
                        'name' => $v->name,
                        'cost_price' => (int) ($v->cost_price ?? $p->cost_price ?? 0),
                        'stocks' => $stockMap[$v->id] ?? [],
                    ])->values(),
                ];
            })->values();

        return [
            'suppliers' => Supplier::active()->orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => $products,
            'variants' => ProductVariant::with('product:id,name')
                ->orderBy('sku')
                ->get(['id', 'sku', 'name', 'product_id', 'cost_price']),
        ];
    }

    public function print(ImportReceipt $receipt)
    {
        $receipt->load(['details.variant', 'supplier', 'warehouse', 'creator', 'confirmer']);

        return Pdf::loadView('pdf.import_receipt', compact('receipt'))
            ->setPaper('a4')
            ->stream($receipt->code.'.pdf');
    }
}
