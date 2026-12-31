<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Services\CheckoutQuote;
use App\Services\CheckoutSubmission;
use App\Services\CouponService;
use App\Services\ProductVariantService;
use App\Services\ShippingFeeService;
use App\Services\VNPayService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    private const BUY_NOW_SESSION_KEY = 'checkout.buy_now';

    private const BUY_NOW_INTENT = 'checkout.buy_now_intent';

    public function __construct(
        private CartService $cartService,
        private CheckoutSubmission $submissions,
        private VNPayService $vnpayService,
    ) {}

    public function index(Request $request, CouponService $coupons): View|RedirectResponse
    {
        if ($request->query('from') === 'cart') {
            session()->forget([self::BUY_NOW_SESSION_KEY, self::BUY_NOW_INTENT]);
        }

        $previous = $request->query('from') === 'cart' ? null : CheckoutQuote::find(old('quote_id'));
        $selection = $previous ? $previous->buyNow : session(self::BUY_NOW_SESSION_KEY);
        $isBuyNow = $selection !== null;

        if ($isBuyNow) {
            $item = $this->resolveBuyNowItem($selection);

            if (! $item) {
                if ($selection === session(self::BUY_NOW_SESSION_KEY)) {
                    session()->forget([self::BUY_NOW_SESSION_KEY, self::BUY_NOW_INTENT]);
                }

                return redirect()
                    ->route('products.index')
                    ->with('error', 'Sản phẩm hoặc phân loại không còn khả dụng.');
            }

            $checkoutItems = collect([$item]);
        } else {
            $cart = $this->cartService->current();

            if ($cart->items()->count() === 0) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Giỏ hàng đang trống, vui lòng thêm sản phẩm trước khi thanh toán.');
            }

            $cart->loadMissing(['items.product.images', 'items.variant.attributeValues.attribute']);

            if ($this->cartService->hasInsufficientStock($cart)) {
                return redirect()
                    ->route('cart.index')
                    ->with('error', 'Giỏ hàng có sản phẩm hết hàng hoặc vượt tồn kho. Vui lòng cập nhật giỏ hàng.');
            }

            $this->cartService->refreshPrices($cart);
            $checkoutItems = $cart->items;
        }

        // Tính subtotal + tổng weight để filter rate
        $subtotal = (int) $checkoutItems->sum(fn ($i) => $i->unit_price * $i->quantity);
        $totalWeightGram = (int) $checkoutItems->sum(function ($i) {
            $w = $i->variant?->weight_gram ?? $i->product?->weight_gram ?? 0;

            return $i->quantity * $w;
        });

        // Chỉ zone active, chỉ rate active + khả dụng cho subtotal & weight hiện tại
        $zones = ShippingZone::active()
            ->with([
                'rates' => fn ($q) => $q
                    ->where('is_active', true)
                    ->forSubtotal($subtotal)
                    ->forWeight($totalWeightGram)
                    ->orderBy('sort_order'),
            ])
            ->get();

        $buyNowKey = $isBuyNow ? ($previous?->intentKey ?? session(self::BUY_NOW_INTENT)) : null;
        $quote = CheckoutQuote::capture($checkoutItems, $zones, $subtotal, $totalWeightGram, $selection, $buyNowKey);
        if ($isBuyNow && ! $buyNowKey) {
            session()->put(self::BUY_NOW_INTENT, $quote->intentKey);
        }
        $code = old('coupon_code');
        $preview = null;
        if (is_string($code) && $code !== '' && mb_strlen($code) <= 50 && Auth::check()) {
            $preview = $coupons->apply($code, (new Cart)->setRelation('items', $checkoutItems), Auth::user());
        }
        $quoteId = $quote->store($preview['coupon'] ?? null, $preview['discount'] ?? 0);
        $user = Auth::user();

        $freeship = $subtotal >= 5_000_000;
        $bulkyPreview = app(ShippingFeeService::class)->bulkyFee($totalWeightGram);
        $selectedRate = null;

        // Bản đồ tỉnh/thành => khu vực giao hàng, dùng để hiển thị phí đúng khu vực khi khách chọn tỉnh
        $zoneIdByProvince = $zones
            ->flatMap(fn (ShippingZone $zone) => collect($zone->provinces ?? [])
                ->mapWithKeys(fn (string $province) => [$province => $zone->id]))
            ->all();

        $addresses = Auth::check() ? Auth::user()->addresses : collect();
        $defaultAddress = $addresses->firstWhere('is_default', true) ?? $addresses->first();

        return view('shop.checkout.index', compact('quoteId', 'preview', 'checkoutItems', 'isBuyNow', 'subtotal', 'zones', 'zoneIdByProvince', 'user', 'addresses', 'defaultAddress', 'freeship', 'bulkyPreview', 'totalWeightGram'));
    }

    public function buyNow(Request $request, ProductVariantService $productVariantService): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('status', 'active')],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'product_id.exists' => 'Sản phẩm không còn khả dụng.',
            'quantity.min' => 'Số lượng tối thiểu là 1.',
            'quantity.max' => 'Số lượng tối đa là 99.',
        ]);

        $product = Product::query()->active()->find($data['product_id']);

        if (! $product) {
            throw ValidationException::withMessages([
                'product_id' => 'Sản phẩm không còn khả dụng.',
            ]);
        }

        $variantId = $data['variant_id'] ?? null;
        $variant = null;

        if ($product->product_type === 'simple') {
            $variant = $productVariantService->ensureDefaultForSimpleProduct($product);

            if (
                $variant->status !== 'active'
                || ($variantId !== null && (int) $variantId !== $variant->id)
            ) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Phân loại mặc định không còn khả dụng.',
                ]);
            }
        } elseif ($product->variants()->exists()) {
            if ($variantId === null) {
                throw ValidationException::withMessages([
                    'variant_id' => 'Vui lòng chọn phân loại sản phẩm.',
                ]);
            }

            $variant = $product->variants()
                ->where('status', 'active')
                ->whereKey($variantId)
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

        if ($variant->available_stock < $data['quantity']) {
            throw ValidationException::withMessages([
                'variant_id' => $variant->available_stock === 0
                    ? 'Phân loại này đã hết hàng.'
                    : 'Tồn kho không đủ cho số lượng đã chọn.',
            ]);
        }

        $variantId = $variant->id;

        session()->put(self::BUY_NOW_INTENT, bin2hex(random_bytes(32)));
        session()->put(self::BUY_NOW_SESSION_KEY, [
            'product_id' => (int) $product->id,
            'variant_id' => $variantId === null ? null : (int) $variantId,
            'quantity' => (int) $data['quantity'],
        ]);

        return redirect()->route('checkout.index');
    }

    public function checkCoupon(Request $request, CouponService $couponService): JsonResponse
    {
        $data = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
        ], [
            'coupon_code.required' => 'Vui lòng nhập mã giảm giá.',
            'coupon_code.max' => 'Mã giảm giá tối đa 50 ký tự.',
        ]);

        $quote = CheckoutQuote::find($request->input('quote_id'));
        if ($request->has('quote_id') && ! $quote) {
            return response()->json(['ok' => false, 'discount' => 0, 'message' => 'Báo giá đã hết hạn. Vui lòng tải lại trang.'], 422);
        }

        $selection = $quote ? $quote->buyNow : session(self::BUY_NOW_SESSION_KEY);
        if ($selection !== null) {
            $buyNowItem = $this->resolveBuyNowItem($selection);
            if (! $buyNowItem) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Thông tin mua ngay không còn hợp lệ.',
                    'discount' => 0,
                ], 422);
            }

            $cart = new Cart;
            $cart->setRelation('items', collect([$buyNowItem]));
        } else {
            $cart = $this->cartService->current();
            $cart->loadMissing(['items.product', 'items.variant']);
            if ($cart->items->isEmpty()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Giỏ hàng đang trống.',
                    'discount' => 0,
                ], 422);
            }

            foreach ($cart->items as $item) {
                if ($error = $item->checkoutError()) {
                    return response()->json(['ok' => false, 'message' => $error, 'discount' => 0], 422);
                }

                $item->unit_price = $item->variant->final_price;
            }
        }

        $result = $couponService->apply(
            $data['coupon_code'],
            $cart,
            Auth::user(),
        );

        return response()->json([
            'ok' => $result['ok'],
            'message' => $result['message'],
            'discount' => $result['discount'] ?? 0,
            'coupon_code' => $result['coupon']->code ?? null,
            'quote_id' => $result['ok'] ? $quote?->store($result['coupon'], $result['discount']) : null,
        ], $result['ok'] ? 200 : 422);
    }

    public function place(CheckoutRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Nếu user đã login nhưng bỏ trống email, fallback về email user
        if (Auth::check() && empty($data['recipient_email'])) {
            $data['recipient_email'] = Auth::user()->email;
        }

        $id = $request->input('quote_id');
        $quote = CheckoutQuote::find($id);
        if (! $quote && session()->has(self::BUY_NOW_SESSION_KEY) && ! is_array(session(self::BUY_NOW_SESSION_KEY))) {
            session()->forget([self::BUY_NOW_SESSION_KEY, self::BUY_NOW_INTENT]);
        }

        try {
            [$order, $conflict] = $this->submissions->submit($id, $quote, $data);
        } catch (QueryException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return $this->review($e->getMessage());
        }

        DB::afterCommit(function () use ($order, $quote, $id) {
            if ($order->wasRecentlyCreated) {
                CheckoutQuote::forget($id);
            }
            if ($quote?->buyNow !== null && session(self::BUY_NOW_INTENT) === $quote->intentKey) {
                session()->forget([self::BUY_NOW_SESSION_KEY, self::BUY_NOW_INTENT]);
            }

            if ($order->wasRecentlyCreated) {
                notifyAdmins(
                    'Đơn hàng mới',
                    'Đơn #'.$order->id.' vừa được tạo',
                    route('admin.orders.show', $order),
                    'order.view',
                );
            }

            // Guest: lưu order id vào session để xem lại
            if (! Auth::check()) {
                $ids = session('guest_order_ids', []);
                $ids[] = $order->id;
                session(['guest_order_ids' => array_unique($ids)]);
            }
        });

        if ($conflict) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Đơn hàng đã được tạo từ lần thanh toán trước. Vui lòng kiểm tra đơn hiện có.');
        }

        if (! $order->wasRecentlyCreated && $order->status !== 'pending') {
            return redirect()->route('orders.show', $order);
        }

        // VNPay: redirect sang cổng thanh toán thay vì vào success
        if ($order->payment_method === 'vnpay') {
            if (! $order->wasRecentlyCreated && ! $order->payments()->oldest('id')->first()?->payable($order)) {
                return redirect()->route('orders.show', $order);
            }

            $paymentUrl = $this->vnpayService->buildPaymentUrl($order, $request->ip());

            return redirect()->away($paymentUrl);
        }

        return redirect()->route('checkout.success', $order);
    }

    private function review(string $reason): RedirectResponse
    {
        return redirect()->route('checkout.index')->withInput()
            ->with('error', $reason)->with('checkout_review', $reason);
    }

    private function resolveBuyNowItem(mixed $buyNowData): ?CartItem
    {
        $item = CartItem::fromBuyNow($buyNowData);
        if (! $item) {
            return null;
        }

        $item->load(['product.images', 'variant.attributeValues.attribute']);
        if ($item->checkoutError()) {
            return null;
        }

        $item->unit_price = $item->variant->final_price;

        return $item;
    }

    public function success(Order $order): View
    {
        // Authorization: user login chỉ xem đơn của mình
        if (Auth::check()) {
            abort_unless($order->user_id === Auth::id(), 403, 'Bạn không có quyền xem đơn này.');
        } else {
            // Guest: chỉ xem được nếu order id có trong session
            $allowed = $order->user_id === null && in_array($order->id, session('guest_order_ids', []), true);
            abort_unless($allowed, 403, 'Bạn không có quyền xem đơn này.');
        }

        $order->load(['items.product.images', 'items.variant.attributeValues.attribute', 'shippingZone', 'statusHistory']);

        return view('shop.checkout.success', compact('order'));
    }
}
