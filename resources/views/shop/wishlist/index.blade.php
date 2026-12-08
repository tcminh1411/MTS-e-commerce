{{-- Mẫu giao diện danh sách yêu thích phía cửa hàng. --}}
@extends ('layouts.storefront')
@section ('title', 'Sản phẩm yêu thích')

@section ('content')
    <x-shop.section-title title="Sản phẩm yêu thích" level="h1" class="mb-6" />

    @if (session('info'))
        <div
            class="mb-4 px-4 py-3 rounded-lg bg-indigo-50 text-indigo-800 text-sm"
        >
            {{ session('info') }}
        </div>
    @endif

    @if ($items->isEmpty())
        <x-shop.empty-state>
            <p>Bạn chưa có sản phẩm yêu thích nào.</p>
            <x-shop.button href="{{ route('products.index') }}" variant="ghost" size="sm">
                <span>Khám phá ngay</span>
                <x-icons.arrow direction="right" />
            </x-shop.button>
        </x-shop.empty-state>
    @else
        <div class="grid grid-cols-3 gap-2 md:grid-cols-4 md:gap-4 lg:grid-cols-4">
            @foreach ($items as $item)
                @if ($item->product)
                    <div class="relative isolate">
                        <x-shop.product-card :product="$item->product" />

                        <form
                            method="POST"
                            action="{{ route('wishlist.toggle', $item->product) }}"
                            class="absolute top-2 right-2 z-10"
                        >
                            @csrf
                            <x-shop.button type="submit" variant="secondary" size="icon"
                                title="Xoá khỏi yêu thích" class="text-red-500 hover:bg-red-50">
                                ✕
                            </x-shop.button>
                        </form>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-6">{{ $items->links() }}</div>
    @endif
@endsection
