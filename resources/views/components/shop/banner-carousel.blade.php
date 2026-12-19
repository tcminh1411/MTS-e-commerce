{{-- Blade template: keep this file in Blade/HTML mode, not CSS. --}}
@props([
'banners',
'label' => 'Banner',
'gridClass' => 'grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2',
'bannerClass' => 'rounded-xl',
])

@php
$banners = $banners->values();
$bannerCount = $banners->count();
$slideCount = (int) ceil($bannerCount / 2);
$top = request()->routeIs('home') && $banners->first()?->position === 'home_top';
$sizes = $bannerCount === 1
? '(min-width: 1280px) 1248px, calc(100vw - 24px)'
: '(min-width: 1280px) 616px, (min-width: 768px) calc(50vw - 24px), calc(100vw - 24px)';
@endphp

<div role="region" aria-roledescription="carousel" aria-label="{{ $label }}" tabindex="0"
    @keydown.left.prevent="previousSlide()" @keydown.right.prevent="nextSlide()"
    class="relative isolate transform-gpu overflow-hidden rounded-xl touch-pan-y group {{ $bannerCount > 1 ? 'aspect-[8/7] md:aspect-[32/7]' : 'aspect-[16/7]' }}"
    x-data="{
        activeSlide: 0,
        slideCount: {{ $slideCount }},
        intervalId: null,
        autoplayReady: false,
        pointerStartX: 0,
        pointerId: null,
        dragOffset: 0,
        dragging: false,
        init() {
            // Tự chạy ngay khi trang tải xong, không cần chờ người dùng tương tác
            const start = () => this.enableAutoplay();
            if (document.readyState === 'complete') {
                start();
            } else {
                window.addEventListener('load', start, { once: true });
            }
        },
        enableAutoplay() {
            this.autoplayReady = true;
            if (!this.$root.matches(':hover, :focus-within')) this.startAutoplay();
        },
        destroy() {
            this.stopAutoplay();
        },
        startAutoplay() {
            if (
                !this.autoplayReady || this.slideCount < 2 ||
                this.intervalId !== null ||
                window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ) {
                return;
            }

            this.intervalId = window.setInterval(() => {
                this.activeSlide = (this.activeSlide + 1) % this.slideCount;
            }, 5000);
        },
        stopAutoplay() {
            window.clearInterval(this.intervalId);
            this.intervalId = null;
        },
        goToSlide(index) {
            if (this.slideCount < 2) return;
            this.activeSlide = (index + this.slideCount) % this.slideCount;
        },
        nextSlide() {
            this.activeSlide = this.activeSlide >= this.slideCount - 1
                ? 0
                : this.activeSlide + 1;
        },
        previousSlide() {
            this.activeSlide = this.activeSlide <= 0
                ? this.slideCount - 1
                : this.activeSlide - 1;
        },
        startDrag(event) {
            if (event.target.closest?.('a, button, .banner-static')) {
                return;
            }
            if (this.slideCount < 2 || event.isPrimary === false) {
                return;
            }

            this.stopAutoplay();
            this.pointerStartX = event.clientX;
            this.pointerId = event.pointerId;
            this.dragOffset = 0;
            this.dragging = true;
        },
        moveDrag(event) {
            if (!this.dragging) {
                return;
            }

            const distance = event.clientX - this.pointerStartX;
            if (Math.abs(distance) > 6 && event.currentTarget.setPointerCapture) {
                if (!event.currentTarget.hasPointerCapture?.(event.pointerId)) {
                    event.currentTarget.setPointerCapture(event.pointerId);
                }
            }
            const atFirstSlide = this.activeSlide === 0 && distance > 0;
            const atLastSlide = this.activeSlide === this.slideCount - 1 && distance < 0;
            this.dragOffset = atFirstSlide || atLastSlide ? distance * 0.25 : distance;
        },
        endDrag(event) {
            if (!this.dragging) {
                return;
            }

            const distance = event.type === 'pointercancel'
                ? 0
                : event.clientX - this.pointerStartX;
            const threshold = Math.min(100, this.$el.clientWidth * 0.15);

            if (event.target.closest?.('a') && Math.abs(distance) > 10) {
                event.preventDefault();
                event.stopPropagation();
            }

            if (distance < -threshold) {
                this.nextSlide();
            } else if (distance > threshold) {
                this.previousSlide();
            }

            this.dragging = false;
            this.dragOffset = 0;
            this.startAutoplay();

            if (event.currentTarget.hasPointerCapture?.(event.pointerId)) {
                event.currentTarget.releasePointerCapture(event.pointerId);
            }
        },
    }" @mouseenter="stopAutoplay()" @mouseleave="startAutoplay()" @focusin="stopAutoplay()"
    @focusout="if (!$el.contains($event.relatedTarget)) startAutoplay()" @pointerdown="startDrag($event)"
    @pointermove="moveDrag($event)" @pointerup="endDrag($event)" @pointercancel="endDrag($event)">
    @foreach (range(0, $slideCount - 1) as $slideIndex)
    @php
    $firstBannerIndex = $slideIndex * 2;
    $firstBanner = $banners->get($firstBannerIndex);
    $secondBanner = $banners->get($firstBannerIndex + 1);
    if ($bannerCount > 1 && !$secondBanner && $bannerCount % 2 === 1 && $slideIndex === $slideCount - 1) {
    $secondBanner = $banners->first();
    }
    @endphp

    <div {{ $slideIndex > 0 ? 'x-cloak' : '' }} x-show="activeSlide === {{ $slideIndex }}"
        x-transition:enter="transform transition duration-700 ease-out" x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transform transition duration-500 ease-in absolute inset-0"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 scale-105" role="group"
        aria-roledescription="slide" aria-label="{{ $slideIndex + 1 }} / {{ $slideCount }}" :style="dragging && activeSlide === {{ $slideIndex }}
                ? 'transform: translateX(' + dragOffset + 'px)'
                : ''"
        class="absolute inset-0 h-full w-full overflow-hidden rounded-xl cursor-grab select-none active:cursor-grabbing {{ $gridClass }} {{ $bannerCount > 1 ? 'grid-rows-2 md:grid-rows-1' : 'grid-rows-1' }}">
        @foreach ([$firstBanner, $secondBanner] as $bannerIndex => $banner)
        @if ($banner)
        @php
        $visibleTop = $top && $slideIndex === 0;
        $priority = $visibleTop && $bannerIndex === 0;
        $srcset = \App\Support\CatalogImage::srcset($banner->image_url);
        $destination = (string) parse_url($banner->link ?? '', PHP_URL_PATH);
        parse_str((string) parse_url($banner->link ?? '', PHP_URL_QUERY), $params);
        $target = is_string($params['brand'] ?? null) && filled($params['brand'])
        ? $params['brand']
        : basename($destination);
        $caption = filled($banner->title)
        ? $banner->title
        : (filled($target)
        ? 'Xem ' . str_replace(['-', '_'], ' ', rawurldecode($target))
        : $label . ' ' . ($firstBannerIndex + $bannerIndex + 1));
        @endphp

        @if ($priority)
        @push('home-preload')
        <link rel="preload" as="image" href="{{ $banner->image_url }}" fetchpriority="high" @if ($srcset)
            imagesrcset="{{ $srcset }}" imagesizes="{{ $sizes }}" @endif />
        @endpush
        @endif

        @if (filled($banner->link))
        <a href="{{ $banner->link }}" aria-label="{{ $caption }}"
            class="banner-link block h-full min-h-0 overflow-hidden isolate transform-gpu {{ $bannerClass }} shadow-sm transition duration-300 hover:shadow-lg {{ $bannerCount === 1 ? 'md:col-span-2' : '' }}">
            <img src="{{ $banner->image_url }}" alt="{{ $caption }}" @if ($srcset) srcset="{{ $srcset }}"
                sizes="{{ $sizes }}" @endif loading="{{ $visibleTop ? 'eager' : 'lazy' }}"
                fetchpriority="{{ $priority ? 'high' : ($visibleTop ? 'auto' : 'low') }}" decoding="async"
                class="pointer-events-none h-full w-full object-cover transition-transform duration-500 hover:scale-105"
                draggable="false" />
        </a>
        @else
        <div
            class="banner-static block h-full min-h-0 overflow-hidden isolate transform-gpu {{ $bannerClass }} shadow-sm {{ $bannerCount === 1 ? 'md:col-span-2' : '' }}">
            <img src="{{ $banner->image_url }}" alt="{{ $caption }}" @if ($srcset) srcset="{{ $srcset }}"
                sizes="{{ $sizes }}" @endif loading="{{ $visibleTop ? 'eager' : 'lazy' }}"
                fetchpriority="{{ $priority ? 'high' : ($visibleTop ? 'auto' : 'low') }}" decoding="async"
                class="pointer-events-none h-full w-full object-cover" draggable="false" />
        </div>
        @endif
        @endif
        @endforeach
    </div>
    @endforeach

    @if ($slideCount > 1)
    <button type="button" aria-label="Banner trước"
        class="absolute left-2 top-1/2 z-20 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-black/40 text-white shadow-lg backdrop-blur-md transition-transform duration-300 sm:left-4 sm:h-12 sm:w-12 hover:scale-110 hover:bg-black/60 focus:outline-none focus:ring-2 focus:ring-white"
        @pointerdown.stop @click.stop="previousSlide()" @mouseenter="stopAutoplay()" @mouseleave="startAutoplay()">
        <svg class="h-5 w-5 sm:h-6 sm:w-6" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M12.5 15L7.5 10L12.5 5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                stroke-linejoin="round" />
        </svg>
    </button>
    <button type="button" aria-label="Banner tiếp theo"
        class="absolute right-2 top-1/2 z-20 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/20 bg-black/40 text-white shadow-lg backdrop-blur-md transition-transform duration-300 sm:right-4 sm:h-12 sm:w-12 hover:scale-110 hover:bg-black/60 focus:outline-none focus:ring-2 focus:ring-white"
        @pointerdown.stop @click.stop="nextSlide()" @mouseenter="stopAutoplay()" @mouseleave="startAutoplay()">
        <svg class="h-5 w-5 sm:h-6 sm:w-6" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M7.5 5L12.5 10L7.5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                stroke-linejoin="round" />
        </svg>
    </button>
    @endif
</div>