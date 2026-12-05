{{-- Danh sách bài viết blog. --}}
@extends ('layouts.storefront')

@section ('title', 'Blog - Tin tức & Hướng dẫn')

@section ('content')
    <div class="space-y-6">
        {{-- Header --}}
        <x-shop.section-title
            title="Blog"
            description="Tin công nghệ, đánh giá sản phẩm và hướng dẫn sử dụng."
            level="h1"
            class="border-b pb-4"
        />

        {{-- Filter --}}
        <div class="flex flex-wrap items-center gap-3">
            <x-shop.button
                href="{{ route('blog.index') }}"
                variant="{{ !request('category') ? 'primary' : 'secondary' }}"
                size="sm"
            >
                Tất cả
            </x-shop.button>
            @foreach ($categories as $cat)
                <x-shop.button
                    href="{{ route('blog.index', ['category' => $cat->slug]) }}"
                    variant="{{ request('category') === $cat->slug ? 'primary' : 'secondary' }}"
                    size="sm"
                >
                    {{ $cat->name }}
                </x-shop.button>
            @endforeach

            <form method="GET" class="ml-auto flex w-full min-w-0 items-center gap-2 sm:w-auto">
                @if (request('category'))
                    <input
                        type="hidden"
                        name="category"
                        value="{{ request('category') }}"
                    />
                @endif
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Tìm bài viết..."
                    class="min-w-0 flex-1 rounded border-gray-300 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:flex-none"
                />
                <x-shop.button type="submit" size="sm">
                    Tìm
                </x-shop.button>
            </form>
        </div>

        {{-- Grid --}}
        @if ($posts->isEmpty())
            <x-shop.empty-state title="Không có bài viết nào.">
                @if (request()->hasAny(['category', 'q']))
                    <x-shop.button href="{{ route('blog.index') }}" variant="ghost" size="sm">
                        Xoá bộ lọc
                    </x-shop.button>
                @endif
            </x-shop.empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($posts as $post)
                    @include ('shop.blog._post_card', ['post' => $post])
                @endforeach
            </div>

            @if ($posts->hasPages())
                <div>{{ $posts->links() }}</div>
            @endif
        @endif
    </div>
@endsection
