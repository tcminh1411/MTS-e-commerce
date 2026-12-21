<?php

namespace App\Http\Controllers\Admin;

use App\Models\Admin;
use App\Http\Controllers\Controller;
use App\Support\AdminSort;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Danh sách đánh giá và lọc theo trạng thái hiển thị.
     */
    public function index(Request $request)
    {
        $extra = request()->validate([
            'rating' => ['nullable', 'string', 'in:5,4,3,2,1'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', \Illuminate\Validation\Rule::when(request()->filled('date_from'), 'after_or_equal:date_from')],
        ]);

        $columnMap = [
            3 => 'rating',
        ];

        $visibility = $request->query('visibility');
        $search = trim((string) $request->query('q'));

        $query = Review::with(['user', 'product', 'order'])
            ->latest();

        if (in_array($visibility, ['visible', 'hidden'], true)) {
            $query->where('is_visible', $visibility === 'visible');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('user', fn ($u) => $u->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $reviews = $query
            ->when(isset($extra['rating']), fn ($q) => $q->where('rating', $extra['rating']))
            ->when(isset($extra['date_from']), fn ($q) => $q->where('created_at', '>=', $extra['date_from'].' 00:00:00'))
            ->when(isset($extra['date_to']), fn ($q) => $q->where('created_at', '<', \Carbon\CarbonImmutable::parse($extra['date_to'])->addDay()->startOfDay()))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap))
            ->paginate(15)->withQueryString();

        // Đếm đánh giá đang hiển thị và đã ẩn cho bộ lọc.
        $counts = [
            'all' => Review::count(),
            'visible' => Review::where('is_visible', true)->count(),
            'hidden' => Review::where('is_visible', false)->count(),
        ];

        return view('admin.reviews.index', compact('reviews', 'counts', 'visibility', 'search'));
    }

    public function hide(Review $review): RedirectResponse
    {
        if (! $review->is_visible) {
            return back()->with('info', 'Đánh giá này đã được ẩn.');
        }

        $review->update(['moderated_by_admin_id' => Admin::record(auth()->id()), 'is_visible' => false]);

        $review->product?->recalculateRating();

        return back()->with('success', 'Đã ẩn đánh giá #'.$review->id.'.');
    }

    public function show(Review $review): RedirectResponse
    {
        if ($review->is_visible) {
            return back()->with('info', 'Đánh giá này đang hiển thị.');
        }

        $review->update(['moderated_by_admin_id' => Admin::record(auth()->id()), 'is_visible' => true]);

        $review->product?->recalculateRating();

        return back()->with('success', 'Đã hiển thị đánh giá #'.$review->id.'.');
    }
}
