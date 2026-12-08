{{-- Bố cục quản trị của ứng dụng. --}}
<!DOCTYPE html>
<html lang="vi" class="admin-scrollbar">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
    <title>
        @yield ('title', 'Admin')
        - MTS
    </title>
    @vite (['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gray-100 font-sans text-xs text-gray-900 antialiased sm:text-sm"
    x-data="{ mobileMenu: false }">
    <div class="flex min-h-screen">
        <div class="fixed right-2 top-1 z-[60] lg:left-[calc(50%+2.5rem)] lg:right-auto lg:top-2 lg:-translate-x-1/2" x-data="{
                open: false,
                closeTimer: null,
                show() {
                    window.clearTimeout(this.closeTimer);
                    this.open = true;
                },
                scheduleClose() {
                    window.clearTimeout(this.closeTimer);
                    this.closeTimer = window.setTimeout(() => {
                        this.open = false;
                    }, 500);
                }
            }" @mouseenter="show()" @mouseleave="scheduleClose()" @focusin="show()"
            @focusout="if (!$el.contains($event.relatedTarget)) scheduleClose()" @click.outside="scheduleClose()">
            <button type="button" @click="show()" :aria-expanded="open.toString()" aria-label="Thông báo"
                class="relative flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-700 shadow hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.17V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.997 6.165 6 8.388 6 11v3.17c0 .386-.149.735-.395 1.01L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                @if ($unread > 0)
                <span
                    class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-xs text-white">
                    {{ $unread > 99 ? '99+' : $unread }}
                </span>
                @endif
            </button>

            <div x-show="open" x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-1"
                class="absolute right-0 top-full mt-2 max-h-96 w-96 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-lg bg-white text-gray-900 shadow-lg ring-1 ring-black/5 lg:left-1/2 lg:right-auto lg:-translate-x-1/2"
                style="display: none">
                <div class="flex items-center justify-between border-b p-3">
                    <span class="font-semibold">Thông báo</span>
                    <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="text-xs text-blue-600 hover:underline">
                            Đánh dấu đã đọc
                        </button>
                    </form>
                </div>
                @forelse (auth()->user()->notifications()->latest()->take(20)->get() as $notification)
                <a href="{{ $notification->data['url'] ?? '#' }}"
                    class="block border-b px-3 py-2 hover:bg-gray-50 {{ $notification->read_at ? '' : 'bg-blue-50' }}">
                    <div class="text-xs font-medium sm:text-sm">{{ $notification->data['title'] ?? 'Thông báo' }}</div>
                    <div class="text-xs text-gray-600">{{ $notification->data['message'] ?? '' }}</div>
                    <div class="text-xs text-gray-400">
                        {{ $notification->data['actor'] ?? '' }} •
                        {{ $notification->data['time'] ?? $notification->created_at->format('H:i d/m') }}
                    </div>
                </a>
                @empty
                <div class="p-3 text-xs text-gray-500 sm:text-sm">Chưa có thông báo nào.</div>
                @endforelse
            </div>
        </div>

        {{-- Mobile backdrop --}}
        <div x-show="mobileMenu" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" @click="mobileMenu = false"
            class="fixed inset-0 z-40 bg-black/50 lg:hidden" style="display: none"></div>
        {{-- SIDEBAR --}}
        <aside
            class="fixed inset-y-0 left-0 z-50 flex h-screen w-64 flex-shrink-0 flex-col border-r border-gray-200 bg-white text-gray-800 transition-transform duration-300 lg:w-20"
            :class="mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
            <div class="flex h-14 flex-shrink-0 items-center justify-center border-b border-gray-200 px-5 lg:h-16 lg:px-2">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-indigo-600">
                    <x-brand-logo class="h-9 w-9 lg:h-11 lg:w-11" />
                    <span class="text-base sm:text-xl lg:hidden">Admin</span>
                </a>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto p-3 text-xs sm:text-sm lg:overflow-visible lg:p-2">
                @php
                $items = [
                ['admin.dashboard', 'Dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0
                01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'dashboard.view'],
                ['admin.categories.index', 'Danh mục', 'M4 6h16M4 10h16M4 14h16M4 18h16', 'category.view'],
                ['admin.brands.index', 'Thương hiệu','M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0
                002-2V8m-9 4h4', 'brand.view'],
                ['admin.attributes.index', 'Thuộc tính', 'M4 6h16M4 12h16M4 18h16', 'attribute.view'],
                ['admin.products.index', 'Sản phẩm', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                'product.view'],
                ['admin.users.index', 'Quản lý tài khoản', 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m16-13a4 4 0
                11-8 0 4 4 0 018 0zm2 13v-2a4 4 0 00-3-3.87M18 3.13a4 4 0 010 7.75', 'user.view'],
                ['admin.warehouses.index', 'Kho hàng', 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2
                0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'warehouse.manage'],
                ['admin.suppliers.index', 'Nhà cung cấp', 'M3 7h11v10H3zM14 10h4l3 3v4h-7zM6 20a2 2 0 100-4 2 2 0 000
                4zm12 0a2 2 0 100-4 2 2 0 000 4z', 'supplier.manage'],
                ['admin.inventories.index', 'Nhập/Xuất kho', 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
                'inventory.view'],
                ['admin.import_receipts.index', 'Phiếu nhập kho', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0
                012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'import-receipt.view'],
                ['admin.orders.index', 'Đơn hàng', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0
                00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'order.view'],
                ['admin.coupons.index', 'Mã giảm giá', 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002
                2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z', 'coupon.view'],
                ['admin.orders.returns.index', 'Đổi trả / Hoàn tiền', 'M16 15v-2a4 4 0 00-4-4H5m0 0l3-3m-3 3l3 3',
                'order.refund'],
                ['admin.reviews.index', 'Đánh giá', 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0
                00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755
                1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976
                2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0
                00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
                'review.manage'],
                ['admin.faqs.index', 'FAQ', 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278
                2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                'content.manage'],
                ['admin.banners.index', 'Banner', 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0
                012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                'content.manage'],
                ['admin.pages.index', 'Trang', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0
                01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'content.manage'],
                ['admin.post_categories.index', 'Danh mục Blog', 'M7 7h.01M7 3h5a2 2 0 011.414.586l7 7a2 2 0 010
                2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z', 'content.manage'],
                ['admin.posts.index', 'Bài viết', 'M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10l4 4v10a2 2 0 01-2 2zM9 12h6m-6
                4h6m-6-8h2', 'content.manage']
                ];
                @endphp



                @php
                $icons = [
                    'home' => 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
                    'cart' => 'M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z',
                    'cube' => 'm21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9',
                    'archive' => 'm20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
                    'document' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
                    'users' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
                    'logout' => 'M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9',
                ];

                // Nhóm chức năng chính hiển thị ở thanh icon; chức năng chi tiết hiện ra khi rê chuột.
                $groups = [
                    ['label' => 'Tổng quan', 'icon' => 'home', 'routes' => ['admin.dashboard']],
                    ['label' => 'Bán hàng', 'icon' => 'cart', 'routes' => ['admin.orders.index', 'admin.orders.returns.index', 'admin.coupons.index', 'admin.reviews.index']],
                    ['label' => 'Sản phẩm', 'icon' => 'cube', 'routes' => ['admin.products.index', 'admin.categories.index', 'admin.brands.index', 'admin.attributes.index']],
                    ['label' => 'Kho hàng', 'icon' => 'archive', 'routes' => ['admin.warehouses.index', 'admin.suppliers.index', 'admin.inventories.index', 'admin.import_receipts.index']],
                    ['label' => 'Nội dung', 'icon' => 'document', 'routes' => ['admin.banners.index', 'admin.pages.index', 'admin.posts.index', 'admin.post_categories.index', 'admin.faqs.index']],
                    ['label' => 'Hệ thống', 'icon' => 'users', 'routes' => ['admin.users.index']],
                ];

                $itemsByRoute = collect($items)->keyBy(0);

                $isActive = function (string $route): bool {
                    if ($route === 'admin.orders.index' && request()->routeIs('admin.orders.returns.*')) {
                        return false;
                    }

                    return request()->routeIs($route) || request()->routeIs(str_replace('.index', '.*', $route));
                };

                $railItem = 'flex items-center gap-3 rounded-lg px-3 py-2 transition lg:flex-col lg:gap-1 lg:px-1 lg:py-2.5 lg:text-center lg:text-[11px] lg:font-medium lg:leading-tight';
                $railIdle = 'text-gray-700 hover:bg-orange-50 hover:text-indigo-700';
                @endphp

                @foreach ($groups as $group)
                @php
                $children = collect($group['routes'])
                    ->map(fn ($route) => $itemsByRoute[$route] ?? null)
                    ->filter(fn ($item) => $item && (! $item[3] || auth()->user()->can($item[3])));
                $groupActive = $children->contains(fn ($item) => $isActive($item[0]));
                @endphp
                @continue($children->isEmpty())

                <div class="group relative">
                    <a href="{{ route($children->first()[0]) }}" @click="mobileMenu = false"
                        class="{{ $railItem }} {{ $groupActive ? 'bg-orange-100 text-indigo-700' : $railIdle }}">
                        <svg class="h-5 w-5 shrink-0 lg:h-6 lg:w-6" fill="none" stroke="currentColor" stroke-width="1.8"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$group['icon']] }}" />
                        </svg>
                        <span>{{ $group['label'] }}</span>
                    </a>

                    @if ($children->count() > 1)
                    {{-- Màn hình nhỏ: liệt kê thẳng chức năng con ngay dưới nhóm --}}
                    <div class="ml-8 mt-1 space-y-0.5 lg:hidden">
                        @foreach ($children as [$route, $label, $icon, $perm])
                        <a href="{{ route($route) }}" @click="mobileMenu = false"
                            class="block rounded-lg px-3 py-1.5 {{ $isActive($route) ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:bg-orange-50' }}">
                            {{ $label }}
                        </a>
                        @endforeach
                    </div>

                    {{-- Màn hình lớn: bảng chức năng chi tiết hiện ra khi rê chuột vào nhóm --}}
                    <div class="absolute left-full top-0 z-50 hidden pl-3 lg:group-focus-within:block lg:group-hover:block">
                        <div class="w-64 rounded-xl border border-gray-200 bg-white p-2 shadow-xl">
                            <div class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-gray-400">
                                {{ $group['label'] }}
                            </div>
                            @foreach ($children as [$route, $label, $icon, $perm])
                            <a href="{{ route($route) }}"
                                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition {{ $isActive($route) ? 'bg-indigo-600 text-white' : 'text-gray-700 hover:bg-orange-50 hover:text-indigo-700' }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}" />
                                </svg>
                                {{ $label }}
                            </a>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                @endforeach
            </nav>

            <div class="flex-shrink-0 space-y-1 border-t border-gray-200 p-3 text-xs lg:p-2">
                <div class="mb-2 text-gray-500 lg:hidden">
                    {{ auth()->user()->full_name }} - {{ auth()->user()->getRoleNames()->implode(', ') }}
                </div>
                <a href="{{ route('home') }}" class="{{ $railItem }} {{ $railIdle }}">
                    <svg class="h-5 w-5 shrink-0 lg:h-6 lg:w-6" fill="none" stroke="currentColor" stroke-width="1.8"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['home'] }}" />
                    </svg>
                    <span>Trang chủ</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="{{ $railItem }} w-full text-red-600 hover:bg-red-50">
                        <svg class="h-5 w-5 shrink-0 lg:h-6 lg:w-6" fill="none" stroke="currentColor" stroke-width="1.8"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['logout'] }}" />
                        </svg>
                        <span>Đăng xuất</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- MAIN --}}
        <div class="flex min-w-0 flex-1 flex-col lg:ml-20">
            <header
                class="sticky top-0 z-40 flex h-12 items-center border-b border-gray-200 bg-white/95 px-3 backdrop-blur lg:hidden">
                <button type="button" @click="mobileMenu = !mobileMenu" :aria-expanded="mobileMenu.toString()"
                    aria-label="Mở menu quản trị"
                    class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-700 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </header>

            <main class="min-w-0 flex-1 overflow-x-hidden p-3 font-sans text-xs text-gray-900 sm:p-6 sm:text-sm">
                @yield ('content')
            </main>
        </div>
    </div>
    @include ('partials.notifications')
</body>

</html>