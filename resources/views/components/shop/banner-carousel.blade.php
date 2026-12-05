{{-- Blade template: keep this file in Blade/HTML mode, not CSS. --}}
@props ([
'banners',
'label' => 'Banner',
'gridClass' => 'grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2',
'bannerClass' => 'rounded-xl',
])

@php
$banners = $banners->values();
$bannerCount = $banners->count();
@endphp

<div role="region" aria-roledescription="carousel" aria-label="{{ $label }}"
    class="relative overflow-hidden {{ $bannerCount > 1 ? 'aspect-[8/7] md:aspect-[32/7]' : 'aspect-[16/7]' }}" x-data="{
        activeSlide: 0,
        slideCount: {{ $bannerCount }},
        intervalId: null,
        startAutoplay() {
            if (
                this.slideCount < 2 ||
                this.intervalId !== null ||
                window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ) {
                return;
            }

            this.intervalId = window.setInterval(() => {
                this.activeSlide = (this.activeSlide + 1) % this.slideCount;
            }, 4000);
        },
        stopAutoplay() {
            window.clearInterval(this.intervalId);
            this.intervalId = null;
        },
    }" x-init="startAutoplay()" @mouseenter="stopAutoplay()" @mouseleave="startAutoplay()" @focusin="stopAutoplay()"
    @focusout="if (!$el.contains($event.relatedTarget)) startAutoplay()">
    @foreach ($banners as $slideIndex => $firstBanner)
    @php
    $secondBanner = $bannerCount > 1
    ? $banners->get(($slideIndex + 1) % $bannerCount)
    : null;
    @endphp

    <div x-show="activeSlide === {{ $slideIndex }}" x-transition:enter="transform transition duration-1000 ease-in-out"
        x-transition:enter-start="translate-x-full opacity-0" x-transition:enter-end="translate-x-0 opacity-100"
        x-transition:leave="transform transition duration-1000 ease-in-out"
        x-transition:leave-start="translate-x-0 opacity-100" x-transition:leave-end="-translate-x-full opacity-0"
        role="group" aria-roledescription="slide" aria-label="{{ $slideIndex + 1 }} / {{ $bannerCount }}"
        style="display: {{ $slideIndex === 0 ? 'grid' : 'none' }};"
        class="absolute inset-0 {{ $gridClass }} h-full {{ $bannerCount > 1 ? 'grid-rows-2 md:grid-rows-1' : 'grid-rows-1' }}">
        @foreach ([$firstBanner, $secondBanner] as $banner)
        @if ($banner)
        <a href="{{ $banner->link ?: '#' }}"
            class="block h-full min-h-0 overflow-hidden {{ $bannerClass }} shadow-sm transition hover:shadow-md {{ $bannerCount === 1 ? 'md:col-span-2' : '' }}">
            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy" decoding="async"
                class="h-full w-full object-cover" />
        </a>
        @endif
        @endforeach
    </div>
    @endforeach
</div>