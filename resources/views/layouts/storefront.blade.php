{{-- Bố cục cửa hàng của ứng dụng. --}}
@if (request()->isMethod('GET') && request()->ajax() && request()->hasHeader('X-MTS-List') && request()->header('X-MTS-List') === request()->route()?->getName())
    <main data-mts-page="{{ request()->route()->getName() }}">@yield('content')</main>
    @php return; @endphp
@endif
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
    @if (request()->routeIs('home'))
    <title>Minh Thái Shop | Điện thoại, laptop và phụ kiện</title>
    <meta name="description" content="Khám phá điện thoại, laptop, máy tính và phụ kiện tại Minh Thái Shop. So sánh cấu hình, xem giá và chọn phiên bản phù hợp với bạn." />
    @stack('home-preload')
    @else
    <title>@yield ('title', config('app.name', 'MTS'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net" />
    <link
        href="https://fonts.bunny.net/css?family=fraunces:400,500,600,700|manrope:400,500,600,700|jetbrains-mono:400,500,600&display=swap"
        rel="stylesheet" />
    @endif
    @vite (['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] {
            display: none !important;
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>

<body class="font-sans antialiased bg-bg text-ink min-h-screen flex flex-col">
    @include('partials.demo-notice')
    @php
    $wishlistCount = auth()->check()
        ? \App\Models\Wishlist::query()->visibleTo(auth()->id())->count()
        : 0;
    $cartCount = \Illuminate\Support\Facades\Auth::check()
    ? \App\Models\Cart::where('user_id', \Illuminate\Support\Facades\Auth::id())
    ->withSum('items', 'quantity')->first()?->items_sum_quantity
    : (session('guest_cart_token')
    ? \App\Models\Cart::where('session_token', session('guest_cart_token'))
    ->withSum('items', 'quantity')->first()?->items_sum_quantity
    : 0);
    @endphp

    <header x-data="{ mobileMenuOpen: false }" x-on:keydown.escape.window="mobileMenuOpen = false"
        class="sticky top-0 z-40 border-b-2 border-indigo-600 bg-white text-ink shadow-sm">
        <div class="mx-auto max-w-7xl px-3 sm:px-4">
            <div class="flex h-16 min-w-0 items-center gap-2 sm:gap-4">
                <a href="{{ route('home') }}" aria-label="Trang chủ Minh Thái Shop"
                    class="flex shrink-0 items-center gap-2 text-2xl font-bold tracking-tight text-ink">
                    <x-brand-logo class="h-10 w-10" />
                </a>

                <form action="{{ route('products.index') }}" method="GET" class="relative min-w-0 flex-1 xl:max-w-lg">
                    <input aria-label="Tìm sản phẩm" name="q" value="{{ request('q') }}" placeholder="Tìm sản phẩm..."
                        class="h-10 w-full min-w-0 rounded-lg border-gray-300 bg-white py-2 pl-3 pr-12 text-sm text-ink" />
                    <x-shop.button type="submit" variant="ghost" size="icon"
                        class="absolute right-1 top-1/2 -translate-y-1/2 !text-gray-500 hover:!bg-transparent hover:!text-indigo-600"
                        aria-label="Tìm kiếm">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </x-shop.button>
                </form>

                <nav class="ml-auto hidden items-center gap-3 text-sm font-medium xl:flex">
                    <a href="{{ route('home') }}" class="hidden md:inline hover:text-indigo-600">Trang chủ</a>
                    <a href="{{ route('products.index') }}" class="hidden md:inline hover:text-indigo-600">Sản phẩm</a>

                    <a href="{{ route('wishlist.index') }}" class="relative hover:text-indigo-600">
                        Yêu thích
                        @if ($wishlistCount)
                        <span
                            class="absolute -top-2 -right-3 bg-red-700 text-white text-[10px] px-1.5 rounded-full">{{ $wishlistCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('cart.index') }}" class="relative hover:text-indigo-600">
                        Giỏ hàng
                        @if ($cartCount)
                        <span
                            class="absolute -top-2 -right-3 bg-red-700 text-white text-[10px] px-1.5 rounded-full">{{ $cartCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('orders.index') }}" class="hover:text-indigo-600">Đơn hàng</a>

                    <a href="{{ route('faq.index') }}" class="hidden md:inline hover:text-indigo-600">FAQ</a>
                    <a href="{{ route('blog.index') }}" class="hover:text-indigo-600">Blog</a>

                    @auth
                    @if (\Illuminate\Support\Facades\Auth::user()->canOpenAdminMenu())
                    <x-shop.button href="{{ route('dashboard') }}" variant="secondary" size="sm"
                        class="border-transparent bg-indigo-50 text-indigo-700 hover:bg-indigo-100">
                        Quản trị
                    </x-shop.button>
                    @endif

                    <a href="{{ route('profile.edit') }}"
                        class="hidden md:flex items-center gap-2 hover:text-indigo-600">
                        @if (\Illuminate\Support\Facades\Auth::user()->avatar_url_full)
                        <img src="{{ \Illuminate\Support\Facades\Auth::user()->avatar_url_full }}" alt="avatar"
                            loading="lazy" decoding="async"
                            class="w-8 h-8 rounded-full object-cover border border-gray-200" />
                        @else
                        <span
                            class="w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center text-xs font-bold">
                            {{ strtoupper(mb_substr(\Illuminate\Support\Facades\Auth::user()->full_name ?? 'U', 0, 1)) }}
                        </span>
                        @endif
                        <span
                            class="hidden md:inline">{{ \Illuminate\Support\Facades\Auth::user()->full_name ?? \Illuminate\Support\Facades\Auth::user()->email }}</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-shop.button type="submit" variant="ghost" size="sm" class="text-red-600 hover:bg-red-50">
                            Đăng xuất
                        </x-shop.button>
                    </form>
                    @else
                    <a href="{{ route('login') }}" class="hover:text-indigo-600">Đăng nhập</a>
                    <x-shop.button href="{{ route('register') }}" size="sm">
                        Đăng ký
                    </x-shop.button>
                    @endauth

                </nav>

                <a href="{{ route('cart.index') }}" aria-label="Giỏ hàng"
                    class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-gray-700 hover:bg-gray-100 xl:hidden">
                    <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 3h2l2.2 11.2a2 2 0 002 1.6h8.9a2 2 0 002-1.6L22 7H6" />
                        <circle cx="10" cy="20" r="1" />
                        <circle cx="18" cy="20" r="1" />
                    </svg>
                    @if ($cartCount)
                    <span
                        class="absolute -right-1 -top-1 min-w-5 rounded-full bg-red-700 px-1 text-center text-[10px] text-white">
                        {{ $cartCount }}
                    </span>
                    @endif
                </a>

                <x-shop.button type="button" variant="ghost" size="icon" class="shrink-0 xl:hidden"
                    x-on:click="mobileMenuOpen = !mobileMenuOpen" x-bind:aria-expanded="mobileMenuOpen"
                    x-bind:aria-label="mobileMenuOpen ? 'Đóng menu' : 'Mở menu'" aria-controls="mobile-navigation">
                    <svg x-show="!mobileMenuOpen" aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="mobileMenuOpen" aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </x-shop.button>
            </div>

            <nav id="mobile-navigation" x-cloak x-show="mobileMenuOpen" x-transition x-on:click="mobileMenuOpen = false"
                class="border-t py-3 xl:hidden">
                <div class="grid grid-cols-3 gap-2
            [&>a]:justify-center
            [&>a]:text-center
            [&>a]:whitespace-normal
            [&>a]:break-words">
                    <a href="{{ route('home') }}"
                        class="flex min-h-10 items-center rounded-lg px-3 py-2 text-sm hover:bg-gray-50">Trang chủ</a>
                    <a href="{{ route('products.index') }}"
                        class="flex min-h-10 items-center rounded-lg px-3 py-2 text-sm hover:bg-gray-50">Sản phẩm</a>
                    <a href="{{ route('wishlist.index') }}"
                        class="flex min-h-10 items-center rounded-lg px-3 py-2 text-sm hover:bg-gray-50">
                        Yêu thích
                        @if ($wishlistCount)
                        ({{ $wishlistCount }})
                        @endif
                    </a>
                    <a href="{{ route('orders.index') }}"
                        class="flex min-h-10 items-center rounded-lg px-3 py-2 text-sm hover:bg-gray-50">Đơn hàng</a>
                    <a href="{{ route('faq.index') }}"
                        class="flex min-h-10 items-center rounded-lg px-3 py-2 text-sm hover:bg-gray-50">FAQ</a>
                    <a href="{{ route('blog.index') }}"
                        class="flex min-h-10 items-center rounded-lg px-3 py-2 text-sm hover:bg-gray-50">Blog</a>
                </div>

                @auth
                <div class="mt-3 grid grid-cols-2 items-center gap-2 border-t pt-3
    @if(auth()->user()->canOpenAdminMenu()) !grid-cols-3 @endif">

                    <a href="{{ route('profile.edit') }}"
                        class="flex min-h-10 min-w-0 items-center justify-center rounded-lg px-2 text-sm hover:bg-gray-50">
                        <span class="truncate">
                            {{ auth()->user()->full_name ?? auth()->user()->email }}
                        </span>
                    </a>

                    @if (auth()->user()->canOpenAdminMenu())
                    <a href="{{ route('dashboard') }}"
                        class="flex min-h-10 items-center justify-center rounded-lg px-2 text-sm text-indigo-700 hover:bg-indigo-50">
                        Quản trị
                    </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-shop.button type="submit" variant="ghost" size="sm"
                            class="w-full text-red-600 hover:bg-red-50">
                            Đăng xuất
                        </x-shop.button>
                    </form>
                </div>
        </div>
        @else
        <div class="mt-3 flex gap-2 border-t pt-3">
            <a href="{{ route('login') }}"
                class="flex min-h-10 flex-1 items-center justify-center rounded-lg border px-3 text-sm hover:bg-gray-50">Đăng
                nhập</a>
            <x-shop.button href="{{ route('register') }}" size="sm" class="flex-1">
                Đăng ký
            </x-shop.button>
        </div>
        @endauth
        </nav>
        </div>
    </header>

    <main data-mts-page="{{ request()->route()?->getName() }}" data-mts-base="{{ url('/') }}"
          class="mx-auto w-full max-w-7xl flex-1 px-3 py-4 sm:px-4 sm:py-6">
        @yield ('content')
    </main>

    <footer class="bg-neutral-800 text-white mt-12">
        @if ($footerPages->isNotEmpty())
        <div class="max-w-7xl mx-auto px-4 pt-6 pb-3 text-sm text-gray-300" style="
                    display: flex;
                    justify-content: center;
                    gap: 24px;
                    flex-wrap: wrap;
                ">
            @foreach ($footerPages as $fp)
            <a href="{{ route('page.show', $fp) }}" class="hover:text-orange-400">{{ $fp->title }}</a>
            @endforeach
        </div>
        @endif
        <div
            class="mx-auto flex max-w-7xl flex-col gap-2 px-3 py-6 text-sm text-gray-400 sm:flex-row sm:justify-between sm:px-4">
            <span>© {{ date('Y') }} MTS - Đồ án tốt nghiệp</span>
            <span>Laravel {{ app()->version() }}</span>
        </div>
    </footer>
    @include ('partials.chatbot')
    @include ('partials.notifications')
</body>

</html>