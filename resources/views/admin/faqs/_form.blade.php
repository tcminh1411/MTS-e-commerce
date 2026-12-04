{{-- Mẫu giao diện form câu hỏi thường gặp trong trang quản trị. --}}
@php
    $isEdit = $faq->exists;
    $action = $isEdit ? route('admin.faqs.update', $faq) : route('admin.faqs.store');
    $categories = \App\Models\Faq::categories();
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($isEdit)
        @method ('PUT')
    @endif

    {{-- Câu hỏi --}}
    <div>
        <x-admin.label class="block font-medium mb-1"
            >Câu hỏi <span class="text-red-500">*</span></x-admin.label>
        <x-admin.input
            type="text"
            name="question"
            value="{{ old('question', $faq->question) }}"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="VD: Làm sao để kiểm tra đơn hàng?"
        />
        @error ('question')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Danh mục --}}
    <div>
        <x-admin.label class="block font-medium mb-1">Danh mục</x-admin.label>
        <x-admin.select
            name="category"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
            <option value="">- Không chọn -</option>
            @foreach ($categories as $key => $label)
                <option
                    value="{{ $key }}"
                    @selected (old('category', $faq->category) === $key)
                >
                    {{ $label }}
                </option>
            @endforeach
        </x-admin.select>
        @error ('category')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Câu trả lời --}}
    <div>
        <x-admin.label class="block font-medium mb-1"
            >Câu trả lời <span class="text-red-500">*</span></x-admin.label>
        <textarea
            name="answer"
            rows="8"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm"
            placeholder="Nội dung trả lời..."
            >{{ old('answer', $faq->answer) }}</textarea
        >
        @error ('answer')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Sort + Active --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Thứ tự hiển thị</x-admin.label>
            <x-admin.input
                type="number"
                name="sort_order"
                min="0"
                max="65535"
                value="{{ old('sort_order', $faq->sort_order) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
            <p class="text-gray-500 mt-1 text-xs sm:text-sm">Số nhỏ hiển thị trước.</p>
            @error ('sort_order')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="flex items-center pt-7">
            <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
                <x-admin.input type="hidden" name="is_active" value="0" />
                <x-admin.input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    :checked="old('is_active', $faq->is_active ?? true)"
                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
                />
                <span class="text-xs sm:text-sm">Hiển thị trên storefront</span>
            </x-admin.label>
        </div>
    </div>

    {{-- Actions --}}
    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm FAQ' }}
        </button>
        <a
            href="{{ route('admin.faqs.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl"
        >
            Hủy
        </a>
    </div>
</form>
