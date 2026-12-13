<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminSort;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use Illuminate\Http\Request;

/** Xử lý các yêu cầu liên quan đến trang tĩnh. */
class PageController extends Controller
{
    public function index(Request $request)
    {
        $extra = request()->validate([
            'footer' => ['nullable', 'string', 'in:yes,no'],
        ]);

        $columnMap = [
            1 => 'title',
            5 => 'updated_at',
        ];

        $query = Page::query();

        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $pages = $query->orderByDesc('updated_at')
            ->when(isset($extra['footer']), fn ($q) => $q->where('show_in_footer', $extra['footer'] === 'yes'))
            ->tap(fn ($builder) => AdminSort::apply($builder, $columnMap))
            ->paginate(15)->withQueryString();

        return view('admin.pages.index', compact('pages'));
    }

    public function create()
    {
        return view('admin.pages.create', ['page' => new Page]);
    }

    public function store(PageRequest $request)
    {
        $data = $request->normalized();

        if (empty($data['slug'])) {
            $data['slug'] = Page::slugify($data['title']);
        } else {
            $data['slug'] = Page::slugify($data['slug']);
        }

        Page::create($data);

        return redirect()
            ->route('admin.pages.index')
            ->with('success', 'Đã tạo trang "'.$data['title'].'".');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(PageRequest $request, Page $page)
    {
        $data = $request->normalized();

        if (empty($data['slug'])) {
            $data['slug'] = Page::slugify($data['title'], $page->id);
        } else {
            $data['slug'] = Page::slugify($data['slug'], $page->id);
        }

        $page->update($data);

        return redirect()
            ->route('admin.pages.index')
            ->with('success', 'Đã cập nhật trang "'.$page->title.'".');
    }

    public function destroy(Page $page)
    {
        $title = $page->title;
        $page->delete();

        return redirect()
            ->route('admin.pages.index')
            ->with('success', 'Đã xoá trang "'.$title.'".');
    }
}
