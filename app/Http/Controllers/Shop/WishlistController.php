<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(): View
    {
        $items = Wishlist::query()
            ->visibleTo(Auth::id())
            ->with(['product' => function ($q) {
                $q->active()
                    ->with([
                        'images',
                        'variants' => fn ($query) => $query
                            ->where('status', 'active')
                            ->with('attributeValues.attribute'),
                    ])
                    ->withCount([
                        'variants',
                        'variants as active_variants_count' => fn ($query) => $query->where('status', 'active'),
                    ]);
            }])
            ->latest()
            ->paginate(12);

        return view('shop.wishlist.index', compact('items'));
    }

    public function toggle(Product $product): RedirectResponse|JsonResponse
    {
        $userId = Auth::id();

        $existing = Wishlist::query()
            ->where('user_id', $userId)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return $this->toggleResponse(false, 'Đã xoá khỏi danh sách yêu thích.');
        }

        Wishlist::create([
            'user_id' => $userId,
            'product_id' => $product->id,
        ]);

        return $this->toggleResponse(true, 'Đã thêm vào danh sách yêu thích.');
    }

    private function toggleResponse(bool $active, string $message): RedirectResponse|JsonResponse
    {
        if (! request()->wantsJson()) {
            return back()->with('success', $message);
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'active' => $active,
            'count' => Wishlist::query()->visibleTo(Auth::id())->count(),
        ]);
    }
}
