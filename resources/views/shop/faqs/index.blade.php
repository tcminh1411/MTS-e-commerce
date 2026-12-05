{{-- Mẫu giao diện danh sách câu hỏi thường gặp phía cửa hàng. --}}
@extends ('layouts.storefront')

@section ('title', 'Câu hỏi thường gặp')

@section ('content')
<div class="max-w-3xl mx-auto py-8 px-4">
    {{-- Hero --}}
    <div class="text-center mb-8">
        <x-shop.section-title
            title="Câu hỏi thường gặp"
            description="Tìm câu trả lời cho các thắc mắc phổ biến về đơn hàng, thanh toán, vận chuyển..."
            level="h1"
            class="mb-0"
        />
    </div>

    @php $categoryLabels = \App\Models\Faq::categories(); @endphp

    @if ($faqs->isEmpty())
    <x-shop.empty-state>Chưa có câu hỏi nào. Vui lòng quay lại sau.</x-shop.empty-state>
    @else
    <div class="space-y-6">
        @foreach ($faqs as $categoryKey => $items)
        <div>
            <h2 class="text-lg font-bold text-gray-900 mb-3 flex items-center gap-2">
                <span class="inline-block w-1.5 h-5 bg-indigo-600 rounded"></span>
                {{ $categoryLabels[$categoryKey] ?? 'Khác' }}
                <span class="text-xs font-normal text-gray-400">({{ $items->count() }})</span>
            </h2>

            <div class="bg-white rounded-xl shadow-sm divide-y">
                @foreach ($items as $faq)
                <details class="group">
                    <summary
                        class="flex cursor-pointer items-center justify-between gap-3 px-4 py-4 transition hover:bg-gray-50 sm:px-5">
                        <span class="font-medium text-gray-900">{{ $faq->question }}</span>
                        <svg class="w-5 h-5 text-gray-400 group-open:rotate-180 transition-transform flex-shrink-0"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </summary>
                    <div class="whitespace-pre-line px-4 pb-4 pt-1 text-sm leading-relaxed text-gray-700 sm:px-5 sm:pb-5">
                        {{ $faq->answer }}
                    </div>
                </details>
                @endforeach
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- CTA --}}
    <div class="mt-8 rounded-xl border border-indigo-200 bg-indigo-50 p-4 text-center sm:mt-10 sm:p-6">
        <p class="text-sm text-gray-700 mb-3">Không tìm thấy câu trả lời bạn cần?</p>
        <x-shop.button href="{{ route('products.index') }}" size="sm">
            Liên hệ hỗ trợ 0916 123 456
        </x-shop.button>
    </div>
</div>
@endsection