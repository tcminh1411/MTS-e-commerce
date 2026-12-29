<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAlertController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'variant_id' => ['nullable', 'integer'],
        ], [
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
        ]);

        return DB::transaction(function () use ($product, $data) {
            $product = Product::query()->active()->lockForUpdate()->findOrFail($product->id);
            $variantId = $data['variant_id'] ?? null;
            if ($variantId !== null || $product->variants()->exists() || $product->product_type === 'variable') {
                $variants = $product->variants()->where('status', 'active')
                    ->when($variantId !== null, fn ($q) => $q->whereKey($variantId))
                    ->limit(2)->lockForUpdate()->get();
                $variant = $variants->count() === 1 ? $variants->first() : null;
                if (! $variant) {
                    throw ValidationException::withMessages(['variant_id' => 'Vui lòng chọn phân loại hợp lệ.']);
                }
                if ($variant->available_stock > 0) {
                    throw ValidationException::withMessages(['variant_id' => 'Phân loại này đang còn hàng.']);
                }
                $variantId = $variant->id;
            }

            $alert = StockAlert::firstOrNew([
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'email' => $data['email'],
            ]);
            if ($alert->exists && $alert->notified_at === null) {
                return $this->alertResponse('Bạn đã đăng ký nhận thông báo rồi.');
            }

            $alert->fill(['user_id' => Auth::id(), 'notified_at' => null])->save();

            return $this->alertResponse('Đã đăng ký. Chúng tôi sẽ email khi có hàng.');
        });
    }

    private function alertResponse(string $message): RedirectResponse|JsonResponse
    {
        return request()->wantsJson()
            ? response()->json(['ok' => true, 'message' => $message])
            : back()->with('success', $message);
    }
}
