<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqRequest;
use App\Models\Faq;
use Illuminate\Http\Request;

/** Xử lý các yêu cầu liên quan đến câu hỏi thường gặp. */
class FaqController extends Controller
{
    /**
     * Danh sách FAQ + filter + search.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));
        $category = $request->query('category');

        $query = Faq::query()->ordered();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                    ->orWhere('answer', 'like', "%{$search}%");
            });
        }

        if ($category && array_key_exists($category, Faq::categories())) {
            $query->where('category', $category);
        }

        $faqs = $query->paginate(15)->withQueryString();

        $counts = [
            'all' => Faq::count(),
            'active' => Faq::where('is_active', true)->count(),
            'inactive' => Faq::where('is_active', false)->count(),
        ];

        return view('admin.faqs.index', compact('faqs', 'counts', 'search', 'category'));
    }

    public function create()
    {
        $faq = new Faq([
            'is_active' => true,
            'sort_order' => (Faq::max('sort_order') ?? 0) + 1,
        ]);

        return view('admin.faqs.create', compact('faq'));
    }

    public function store(FaqRequest $request)
    {
        $data = $request->normalized();

        Faq::create($data);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'Đã thêm FAQ mới.');
    }

    public function edit(Faq $faq)
    {
        return view('admin.faqs.edit', compact('faq'));
    }

    public function update(FaqRequest $request, Faq $faq)
    {
        $data = $request->normalized();

        $faq->update($data);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'Đã cập nhật FAQ #'.$faq->id.'.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete();

        return back()->with('success', 'Đã xoá FAQ #'.$faq->id.'.');
    }
}
