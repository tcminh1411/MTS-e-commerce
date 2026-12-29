<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use App\Services\ProductVariantService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(
        private CartService $cart,
        private ProductVariantService $productVariantService,
    ) {}

    public function index()
    {
        session()->forget('checkout.buy_now');

        return view('shop.cart.index', $this->cartData());
    }

    private function cartData(): array
    {
        $cart = $this->cart->current();
        $cart->loadMissing('items.product.images', 'items.variant.attributeValues.attribute');
        $this->cart->refreshPrices($cart);
        $hasInsufficientStock = $this->cart->hasInsufficientStock($cart);

        return compact('cart', 'hasInsufficientStock');
    }

    private function cartResponse(string $message)
    {
        if (! request()->wantsJson()) {
            return back()->with('success', $message);
        }

        $data = $this->cartData();

        return response()->json([
            'ok' => true,
            'message' => $message,
            'count' => $data['cart']->total_quantity,
            'subtotal' => $data['cart']->subtotal,
            'html' => view('shop.cart.index', $data + ['ajaxOnly' => true])->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        session()->forget('checkout.buy_now');

        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $variant = null;

        if ($product->product_type === 'simple') {
            $variant = $this->productVariantService->ensureDefaultForSimpleProduct($product);

            if (
                $variant->status !== 'active'
                || (isset($data['variant_id']) && (int) $data['variant_id'] !== $variant->id)
            ) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Phân loại mặc định không còn khả dụng.',
                ]);
            }
        } elseif ($product->variants()->exists()) {
            if (empty($data['variant_id'])) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Vui lòng chọn phân loại sản phẩm.',
                ]);
            }

            $variant = $product->variants()
                ->where('status', 'active')
                ->whereKey($data['variant_id'])
                ->first();

            if (! $variant) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Phân loại không hợp lệ cho sản phẩm này.',
                ]);
            }
        } else {
            throw ValidationException::withMessages([
                'variant_id' => 'Sản phẩm chưa có biến thể để kiểm tra tồn kho.',
            ]);
        }

        $this->cart->add($product, $variant, $data['quantity']);

        return $request->wantsJson()
            ? response()->json(['ok' => true, 'count' => $this->cart->current()->items()->sum('quantity')])
            : back()->with('success', 'Đã thêm vào giỏ hàng.');
    }

    public function update(Request $request, CartItem $item)
    {
        abort_unless((int) $item->cart_id === (int) $this->cart->current()->id, 404);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99']]);

        if ($data['quantity'] > 0 && $item->variant_id !== null) {
            $variant = $item->variant()->first();

            if (! $variant) {
                throw ValidationException::withMessages([
                    'quantity' => 'Phân loại không còn khả dụng. Vui lòng xóa sản phẩm khỏi giỏ.',
                ]);
            }

            if ($data['quantity'] > $variant->available_stock) {
                throw ValidationException::withMessages([
                    'quantity' => $variant->available_stock === 0
                        ? 'Phân loại này đã hết hàng. Vui lòng xóa sản phẩm khỏi giỏ.'
                        : 'Số lượng vượt quá tồn kho hiện tại.',
                ]);
            }
        }

        $this->cart->updateQty($item, $data['quantity']);

        return $this->cartResponse('Đã cập nhật giỏ hàng.');
    }

    public function destroy(CartItem $item)
    {
        abort_unless((int) $item->cart_id === (int) $this->cart->current()->id, 404);

        $this->cart->remove($item);

        return $this->cartResponse('Đã xoá sản phẩm khỏi giỏ.');
    }

    public function clear()
    {
        $this->cart->clear();

        return $this->cartResponse('Đã xoá toàn bộ giỏ hàng.');
    }
}
