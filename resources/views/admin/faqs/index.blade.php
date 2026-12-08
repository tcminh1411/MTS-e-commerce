{{-- Mẫu giao diện danh sách câu hỏi thường gặp trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'FAQ')
@section ('page_title', 'Câu hỏi thường gặp')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách câu hỏi thường gặp
            <span class="text-gray-500">({{ $counts['all'] }})</span>
        </h2>
        <x-admin.create-button :href="route('admin.faqs.create')" label="Thêm FAQ" />
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.faqs.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="faq-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input type="text" name="q" value="{{ $search }}" placeholder="Tìm câu hỏi / câu trả lời..." id="faq-search"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Danh mục</x-admin.label>
            <x-admin.select name="category" class="border rounded-lg sm:rounded-xl px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả danh mục</option>
                @foreach (\App\Models\Faq::categories() as $key => $label)
                <option value="{{ $key }}" @selected ($category===$key)>
                    {{ $label }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Tìm
        </button>
        @if ($search || $category)
        <a href="{{ route('admin.faqs.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">
            Xoá lọc
        </a>
        @endif
    </form>

    <div class="text-gray-500 text-xs sm:text-sm">
        Hiển thị:
        <span class="font-semibold text-green-700">{{ $counts['active'] }}</span>
        · Ẩn:
        <span class="font-semibold text-gray-700">{{ $counts['inactive'] }}</span>
    </div>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        @if ($faqs->isEmpty())
        <div class="p-8 text-center text-gray-500">
            Không có FAQ nào.
        </div>
        @else
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                    <tr>
                        <th class="px-3 py-2 w-20 text-center"><x-admin.sort-button label="Sort" :column="0" /></th>
                        <th class="px-3 py-2"><x-admin.sort-button label="Câu hỏi" :column="1" /></th>
                        <th class="px-3 py-2 w-48">Danh mục</th>
                        <th class="px-3 py-2 w-32 text-center">
                            Hiển thị
                        </th>
                        <th class="px-3 py-2 w-32">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($faqs as $faq)
                    <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sort</span>
                            {{ $faq->sort_order }}
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Câu hỏi</span>
                            <div class="font-medium text-gray-900">
                                {{ $faq->question }}
                            </div>
                            <div class="text-gray-500 mt-1 text-xs sm:text-sm">
                                {{ \Illuminate\Support\Str::limit($faq->answer, 100) }}
                            </div>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                            <x-admin.badge class="bg-indigo-50 text-indigo-700">
                                {{ $faq->category_label }}
                            </x-admin.badge>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                            @if ($faq->is_active)
                            <x-admin.badge
                                class="bg-orange-100 text-orange-800">Hiện</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-gray-100 text-gray-700">Ẩn</x-admin.badge>
                            @endif
                        </td>
                        <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                            <div class="flex items-center gap-2">
                                <x-admin.edit-link :href="route('admin.faqs.edit', $faq)" icon-only />
                                <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}"
                                    data-confirm="Xoá FAQ #{{ $faq->id }}?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                                    @csrf
                                    @method ('DELETE')
                                    <x-admin.delete-button icon-only />
                                </form>
                            </div>
                        </div></td>
                    </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        </div>
        <div class="p-3 sm:p-4 border-t"><div class="max-w-full overflow-x-auto">{{ $faqs->links() }}</div></div>
        @endif
    </div>
</div>
@endsection