<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Admin;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductVariantService;
use App\Support\AdminSort;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(): View
    {
        $q = Product::with(['category', 'brand'])
            ->withCount('images')->withExists(['variants as has_inventory_activity' => fn ($q) => $q->inUse()]);

        if (request()->filled('q')) {
            $kw = trim((string) request('q'));
            $q->where(fn ($x) => $x->where('name', 'like', "%{$kw}%")
                ->orWhere('sku', 'like', "%{$kw}%"));
        }

        if (request()->filled('category_id')) {
            $children = Category::query()->get(['id', 'parent_id'])->groupBy('parent_id');
            $pending = [request()->integer('category_id')];
            $seen = [];
            while ($pending !== []) {
                $id = array_pop($pending);
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                foreach ($children->get($id, []) as $child) {
                    $pending[] = $child->id;
                }
            }
            $q->whereIn('category_id', array_keys($seen));
        }

        if ($st = request('status')) {
            $q->where('status', $st);
        }

        $extra = request()->validate([
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:9999999999999', Rule::when(request()->filled('min_price'), 'gte:min_price')],
            'stock_state' => ['nullable', 'string', 'in:in,out'],
        ]);
        $inStock = fn ($v) => $v->where('status', 'active')->where('stock', '>', 0);

        $effectivePrice = 'CASE WHEN sale_price < price THEN sale_price ELSE price END';
        $columnMap = [
            1 => 'name',
            4 => fn () => DB::raw($effectivePrice),
        ];

        $products = $q
            ->when(isset($extra['brand_id']), fn ($q) => $q->where('brand_id', $extra['brand_id']))
            ->when(isset($extra['min_price']), fn ($q) => $q->whereRaw("($effectivePrice) >= ?", [$extra['min_price']]))
            ->when(isset($extra['max_price']), fn ($q) => $q->whereRaw("($effectivePrice) <= ?", [$extra['max_price']]))
            ->when(($extra['stock_state'] ?? null) === 'in', fn ($q) => $q->whereHas('variants', $inStock))
            ->when(($extra['stock_state'] ?? null) === 'out', fn ($q) => $q->whereDoesntHave('variants', $inStock))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap))
            ->paginate(15)->withQueryString();

        $categories = Category::treeForSelect();

        $brandOptions = Brand::query()->orderBy('name')->pluck('name', 'id')->all();

        return view('admin.products.index', compact('brandOptions', 'products', 'categories'));
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['status' => 'active', 'price' => 0, 'product_type' => 'simple']),
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'attributes' => Attribute::with('values')->orderBy('sort_order')->orderBy('name')->get(),
            'assignedAttributeSettings' => [],
            'existingVariants' => [], // Mảng rỗng khi tạo mới
        ]);
    }

    public function store(
        ProductRequest $request,
        ProductVariantService $productVariantService
    ): RedirectResponse {
        $product = DB::transaction(function () use ($request, $productVariantService) {
            $data = $this->prepareData($request);

            // Form có thể gửi tên thuộc tính dù chưa chọn giá trị tạo biến thể.
            if (empty($request->input('variants', []))) {
                $request->merge(['variation_attribute_ids' => []]);
                $data['product_type'] = 'simple';
            }

            $product = Product::create($data);
            $this->syncAttributes($product, $request);
            $this->syncVariants($product, $request);

            if ($product->product_type === 'simple') {
                $productVariantService->ensureDefaultForSimpleProduct($product);
            } elseif (! $product->variants()->exists()) {
                throw ValidationException::withMessages([
                    'variants' => 'Chưa tạo được biến thể. Vui lòng kiểm tra giá trị thuộc tính và SKU.',
                ]);
            }

            $newImageAttributeValueIds = $this->syncImageColorMappings($product, $request);
            $this->validatePrimaryImageSelection($product, $request);
            $newImageIds = $this->handleImages($product, $request, $newImageAttributeValueIds);
            $this->syncPrimaryImage($product, $request, $newImageIds);

            return $product;
        });

        notifyAdmins(
            'Sản phẩm mới',
            'Sản phẩm '.$product->name.' vừa được thêm',
            route('admin.products.index'),
            'product.view',
        );

        return redirect()->route('admin.products.index')
            ->with('success', "Đã thêm sản phẩm #{$product->id}.");
    }

    public function edit(Product $product): View
    {
        $product->load([
            'images',
            'productAttributes.attribute.values',
            'variants' => fn ($q) => $q->with('attributeValues')->withExists(['receiptLines as managed_cost' => fn ($q) => $q->whereHas('receipt', fn ($q) => $q->where('status', 'completed'))]),
        ]);

        // Chuyển dữ liệu biến thể hiện tại thành JSON để JavaScript đọc
        $existingVariants = $product->variants->map(function ($variant) {
            return [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'name' => $variant->name,
                'price' => (int) $variant->price,
                'sale_price' => $variant->sale_price === null ? null : (int) $variant->sale_price,
                'cost_price' => $variant->cost_price,
                'managed_cost' => $variant->managed_cost,
                'stock' => $variant->stock,
                'status' => $variant->status,
                'attribute_value_ids' => $variant->attributeValues->pluck('id')->toArray(),
            ];
        })->values()->toArray();

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'attributes' => Attribute::with('values')->orderBy('sort_order')->orderBy('name')->get(),
            'assignedAttributeSettings' => $product->productAttributes
                ->mapWithKeys(fn ($productAttribute) => [
                    $productAttribute->attribute_id => ['is_variation' => $productAttribute->is_variation],
                ])
                ->all(),
            'existingVariants' => $existingVariants, // Truyền sang View
        ]);
    }

    public function update(
        ProductRequest $request,
        Product $product,
        ProductVariantService $productVariantService
    ): RedirectResponse {
        DB::transaction(function () use ($request, $product, $productVariantService) {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            $product->variants()->reorder('id')->lockForUpdate()->get();
            $data = $this->prepareData($request, $product);
            $hasSubmittedVariants = ! empty($request->input('variants', []));

            if (! $hasSubmittedVariants) {
                // Tránh xóa ma trận và làm mất liên kết kho khi form gửi rỗng.
                $hasConfiguredVariants = $product->variants()
                    ->whereHas('attributeValues')
                    ->exists();

                if ($hasConfiguredVariants || $product->variants()->count() > 1) {
                    throw ValidationException::withMessages([
                        'variants' => 'Sản phẩm đang có biến thể. Vui lòng kiểm tra lại danh sách biến thể trước khi lưu.',
                    ]);
                }

                $request->merge(['variation_attribute_ids' => []]);
                $data['product_type'] = 'simple';
            }

            $product->update($data);
            $this->syncAttributes($product, $request);

            if ($hasSubmittedVariants) {
                $this->syncVariants($product, $request);
            }

            if ($product->product_type === 'simple') {
                $productVariantService->ensureDefaultForSimpleProduct($product);
            } elseif (! $product->variants()->exists()) {
                throw ValidationException::withMessages([
                    'variants' => 'Chưa tạo được biến thể. Vui lòng kiểm tra giá trị thuộc tính và SKU.',
                ]);
            }

            $newImageAttributeValueIds = $this->syncImageColorMappings($product, $request);
            $this->validatePrimaryImageSelection($product, $request);

            if ($ids = $request->input('remove_images', [])) {
                $images = ProductImage::where('product_id', $product->id)
                    ->whereIn('id', $ids)
                    ->get();

                foreach ($images as $image) {
                    $this->deleteLocalImage($image);
                    $image->delete();
                }
            }

            $newImageIds = $this->handleImages($product, $request, $newImageAttributeValueIds);
            $this->syncPrimaryImage($product, $request, $newImageIds);
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function destroy(Product $product, ProductVariantService $service): RedirectResponse
    {
        DB::transaction(function () use ($product, $service) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $service->assertRemovable($product);
            foreach ($product->images as $img) {
                $this->deleteLocalImage($img);
            }
            $product->delete();
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Đã xoá sản phẩm.');
    }

    /* ---------- Helpers ---------- */
    private function prepareData(ProductRequest $request, ?Product $product = null): array
    {
        $data = $request->validated();
        unset(
            $data['images'],
            $data['new_image_attribute_value_ids'],
            $data['existing_image_attribute_value_ids'],
            $data['primary_image'],
            $data['remove_images'],
            $data['delete_variant_ids'],
            $data['attribute_ids'],
            $data['variation_attribute_ids'],
            $data['variants'], // Xóa mảng variants khỏi data chính
        );

        $data['product_type'] = ! empty($request->input('variation_attribute_ids'))
            || ($product?->variants()->count() ?? 0) > 1
            ? 'variable'
            : 'simple';

        if (empty($data['slug'])) {
            $base = Str::slug($data['name']);
            $slug = $base;
            $i = 0;
            $ignoreId = $product?->id;

            while (Product::withTrashed()->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
            ) {
                $slug = $base.'-'.(++$i);
            }
            $data['slug'] = $slug;
        }

        if (empty($data['sku'])) {
            $data['sku'] = 'P-'.strtoupper(Str::random(8));
        }

        $data['is_featured'] = $request->boolean('is_featured');
        unset($data['created_by']);
        if ($product === null) {
            $data['created_by'] = Admin::record($request->user()->id);
        }

        if ($data['status'] === 'active' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function syncAttributes(Product $product, ProductRequest $request): void
    {
        $attributeIds = array_map('intval', $request->input('attribute_ids') ?? []);
        $variationAttributeIds = array_map('intval', $request->input('variation_attribute_ids') ?? []);

        if (array_diff($variationAttributeIds, $attributeIds) !== []) {
            throw ValidationException::withMessages([
                'variation_attribute_ids' => 'Chỉ có thể dùng thuộc tính đã gán cho sản phẩm để tạo biến thể.',
            ]);
        }

        $usedAttributeIds = DB::table('variant_attribute_values')
            ->join('attribute_values', 'attribute_values.id', '=', 'variant_attribute_values.attribute_value_id')
            ->join('product_variants', 'product_variants.id', '=', 'variant_attribute_values.variant_id')
            ->where('product_variants.product_id', $product->id)
            ->distinct()
            ->pluck('attribute_values.attribute_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($usedAttributeIds, $variationAttributeIds) !== []) {
            throw ValidationException::withMessages([
                'attribute_ids' => 'Không thể bỏ thuộc tính đang được dùng bởi biến thể.',
            ]);
        }

        $product->productAttributes()->delete();

        foreach ($attributeIds as $sortOrder => $attributeId) {
            $product->productAttributes()->create([
                'attribute_id' => $attributeId,
                'is_variation' => in_array($attributeId, $variationAttributeIds, true),
                'sort_order' => $sortOrder,
            ]);
        }
    }

    /**
     * Hàm xử lý Ma trận Biến thể (Thêm/Sửa/Xóa mềm)
     */
    private function syncVariants(Product $product, ProductRequest $request): void
    {
        $submittedVariants = $request->input('variants', []);
        $submittedVariantIds = [];
        $existing = $product->variants()->reorder('id')->lockForUpdate()->get()->keyBy('id');
        $hasVariationAttributes = $product->productAttributes()
            ->where('is_variation', true)
            ->exists();

        // 1. Duyệt qua các biến thể từ Form gửi lên
        foreach ($submittedVariants as $vData) {
            $attributeValueIds = $vData['attribute_value_ids'] ?? [];

            if (empty($vData['sku']) || ($hasVariationAttributes && empty($attributeValueIds))) {
                continue; // Bỏ qua nếu dữ liệu không hợp lệ
            }

            // Nếu có ID -> Cập nhật biến thể cũ
            if (! empty($vData['id'])) {
                $variant = $existing->get($vData['id']);
                if (! $variant || in_array($variant->id, $submittedVariantIds, true)) {
                    throw ValidationException::withMessages(['variants' => 'Biến thể trùng, đã bị xóa hoặc không thuộc sản phẩm. Vui lòng tải lại trang.']);
                }
                $variantData = [
                    'sku' => $vData['sku'],
                    'name' => $vData['name'] ?? '',
                    'price' => $vData['price'] ?? 0,
                    'sale_price' => $vData['sale_price'] ?? null,
                    'status' => $vData['status'] ?? 'active',
                ];
                if (array_key_exists('cost_price', $vData) && ! $variant->receiptLines()->whereHas('receipt', fn ($q) => $q->where('status', 'completed'))->exists()) {
                    $variantData['cost_price'] = $vData['cost_price'];
                }
                $variant->update($variantData);
                $submittedVariantIds[] = $variant->id;
                $variant->attributeValues()->sync($attributeValueIds);
            }
            // Nếu không có ID -> Tạo biến thể mới
            else {
                $variant = $product->variants()->create([
                    'sku' => $vData['sku'],
                    'name' => $vData['name'] ?? '',
                    'price' => $vData['price'] ?? 0,
                    'sale_price' => $vData['sale_price'] ?? null,
                    'cost_price' => array_key_exists('cost_price', $vData)
                        ? $vData['cost_price']
                        : $product->cost_price,
                    'status' => $vData['status'] ?? 'active',
                    'is_default' => false,
                ]);
                $submittedVariantIds[] = $variant->id;
                $variant->attributeValues()->sync($attributeValueIds);
            }
        }

        // 2. Những biến thể cũ không còn trong Form -> Xóa mềm (Soft Delete)
        // Giúp bảo vệ dữ liệu của các đơn hàng cũ
        if ($product->exists) {
            app(ProductVariantService::class)->assertRemovable($product, $submittedVariantIds);
            $variantsToRemove = $product->variants()
                ->whereNotIn('id', $submittedVariantIds)
                ->get();

            foreach ($variantsToRemove as $oldVariant) {
                // Chỉ xóa mềm, không xóa cứng khỏi database
                $oldVariant->delete();
            }
        }
    }

    private function syncImageColorMappings(Product $product, ProductRequest $request): array
    {
        $submittedMappings = (array) $request->input('existing_image_attribute_value_ids', []);
        $existingImages = $product->images()->get();
        $existingImageIds = $existingImages->modelKeys();
        $submittedImageIds = array_map('intval', array_keys($submittedMappings));

        if (array_diff($submittedImageIds, $existingImageIds) !== []) {
            throw ValidationException::withMessages([
                'images' => 'Ảnh được chọn không thuộc sản phẩm này.',
            ]);
        }

        $removedImageIds = array_map('intval', (array) $request->input('remove_images', []));
        $validColorValueIds = DB::table('variant_attribute_values')
            ->join('attribute_values', 'attribute_values.id', '=', 'variant_attribute_values.attribute_value_id')
            ->join('attributes', 'attributes.id', '=', 'attribute_values.attribute_id')
            ->join('product_variants', 'product_variants.id', '=', 'variant_attribute_values.variant_id')
            ->join('product_attributes', function ($join) {
                $join->on('product_attributes.product_id', '=', 'product_variants.product_id')
                    ->on('product_attributes.attribute_id', '=', 'attributes.id')
                    ->where('product_attributes.is_variation', true);
            })
            ->where('product_variants.product_id', $product->id)
            ->whereNull('product_variants.deleted_at')
            ->where('attributes.type', 'color')
            ->distinct()
            ->pluck('attribute_values.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $resolvedExistingMappings = [];
        $usedColorValueIds = [];
        foreach ($existingImages as $image) {
            if (in_array($image->id, $removedImageIds, true)) {
                continue;
            }

            $value = array_key_exists($image->id, $submittedMappings)
                ? $submittedMappings[$image->id]
                : $image->attribute_value_id;
            $attributeValueId = filled($value) ? (int) $value : null;

            if ($attributeValueId !== null && ! in_array($attributeValueId, $validColorValueIds, true)) {
                if (array_key_exists($image->id, $submittedMappings)) {
                    throw ValidationException::withMessages([
                        "existing_image_attribute_value_ids.{$image->id}" => 'Chỉ có thể chọn màu đang dùng trong biến thể của sản phẩm.',
                    ]);
                }

                $attributeValueId = null;
            }

            if ($attributeValueId !== null && in_array($attributeValueId, $usedColorValueIds, true)) {
                throw ValidationException::withMessages([
                    "existing_image_attribute_value_ids.{$image->id}" => 'Mỗi màu chỉ được liên kết với một ảnh.',
                ]);
            }

            if ($attributeValueId !== null) {
                $usedColorValueIds[] = $attributeValueId;
            }

            $resolvedExistingMappings[$image->id] = $attributeValueId;
        }

        $newMappings = (array) $request->input('new_image_attribute_value_ids', []);
        $uploadedImages = (array) $request->file('images', []);
        $newImageAttributeValueIds = [];

        foreach ($newMappings as $index => $value) {
            if (! array_key_exists($index, $uploadedImages)) {
                throw ValidationException::withMessages([
                    'images' => 'Chọn lại tệp ảnh trước khi gán màu.',
                ]);
            }

            $attributeValueId = filled($value) ? (int) $value : null;

            if ($attributeValueId !== null && ! in_array($attributeValueId, $validColorValueIds, true)) {
                throw ValidationException::withMessages([
                    "new_image_attribute_value_ids.{$index}" => 'Chỉ có thể chọn màu đang dùng trong biến thể của sản phẩm.',
                ]);
            }

            if ($attributeValueId !== null && in_array($attributeValueId, $usedColorValueIds, true)) {
                throw ValidationException::withMessages([
                    "new_image_attribute_value_ids.{$index}" => 'Mỗi màu chỉ được liên kết với một ảnh.',
                ]);
            }

            if ($attributeValueId !== null) {
                $usedColorValueIds[] = $attributeValueId;
            }

            $newImageAttributeValueIds[$index] = $attributeValueId;
        }

        $product->images()->update([
            'attribute_value_id' => null,
            'variant_id' => null,
        ]);

        foreach ($resolvedExistingMappings as $imageId => $attributeValueId) {
            if ($attributeValueId !== null) {
                $product->images()->whereKey($imageId)->update([
                    'attribute_value_id' => $attributeValueId,
                ]);
            }
        }

        return $newImageAttributeValueIds;
    }

    private function validatePrimaryImageSelection(Product $product, ProductRequest $request): void
    {
        $primaryImageKey = $request->input('primary_image');

        if (! filled($primaryImageKey)) {
            return;
        }

        if (preg_match('/^existing:(\d+)$/', $primaryImageKey, $matches)) {
            $primaryImageId = (int) $matches[1];
            $removedImageIds = array_map('intval', (array) $request->input('remove_images', []));

            if (
                in_array($primaryImageId, $removedImageIds, true)
                || ! $product->images()->whereKey($primaryImageId)->exists()
            ) {
                throw ValidationException::withMessages([
                    'primary_image' => 'Chọn một ảnh hiện có hoặc ảnh vừa tải lên làm ảnh chính.',
                ]);
            }

            return;
        }

        if (preg_match('/^new:(\d+)$/', $primaryImageKey, $matches)) {
            $uploadedImages = (array) $request->file('images', []);

            if (array_key_exists((int) $matches[1], $uploadedImages)) {
                return;
            }
        }

        throw ValidationException::withMessages([
            'primary_image' => 'Chọn một ảnh hiện có hoặc ảnh vừa tải lên làm ảnh chính.',
        ]);
    }

    private function handleImages(Product $product, ProductRequest $request, array $newImageAttributeValueIds): array
    {
        if (! $request->hasFile('images')) {
            return [];
        }

        $startSort = (int) $product->images()->max('sort_order');
        $newImageIds = [];

        foreach ($request->file('images') as $i => $file) {
            $path = $file->store("products/{$product->id}", 'public');

            $image = $product->images()->create([
                'variant_id' => null,
                'attribute_value_id' => $newImageAttributeValueIds[$i] ?? null,
                'url' => $path,
                'alt' => $product->name,
                'sort_order' => $startSort + $i + 1,
                'is_primary' => false,
            ]);
            $newImageIds[$i] = $image->id;
        }

        return $newImageIds;
    }

    private function syncPrimaryImage(Product $product, ProductRequest $request, array $newImageIds): void
    {
        $primaryImageKey = $request->input('primary_image');
        $primaryImageId = null;

        if (filled($primaryImageKey)) {
            if (preg_match('/^existing:(\d+)$/', $primaryImageKey, $matches)) {
                $primaryImageId = $product->images()->whereKey((int) $matches[1])->value('id');
            } elseif (preg_match('/^new:(\d+)$/', $primaryImageKey, $matches)) {
                $primaryImageId = $newImageIds[(int) $matches[1]] ?? null;
            }

            if ($primaryImageId === null) {
                throw ValidationException::withMessages([
                    'primary_image' => 'Chọn một ảnh hiện có hoặc ảnh vừa tải lên làm ảnh chính.',
                ]);
            }
        } else {
            $primaryImageId = $product->images()
                ->where('is_primary', true)
                ->value('id')
                ?? $product->images()->orderBy('sort_order')->orderBy('id')->value('id');
        }

        $product->images()->update(['is_primary' => false]);

        if ($primaryImageId !== null) {
            $product->images()->whereKey($primaryImageId)->update(['is_primary' => true]);
        }
    }

    private function deleteLocalImage(ProductImage $image): void
    {
        $path = $image->getRawOriginal('url');

        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}
