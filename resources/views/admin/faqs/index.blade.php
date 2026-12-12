{{-- Mẫu giao diện danh sách câu hỏi thường gặp trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'FAQ')
@section ('page_title', 'Câu hỏi thường gặp')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách câu hỏi thường gặp" :count="$counts['all']"
        :create-href="route('admin.faqs.create')" create-label="Thêm FAQ" />

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.faqs.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-12 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0 lg:col-span-5">
            <x-admin.label for="faq-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input type="text" name="q" value="{{ $search }}" placeholder="Tìm câu hỏi / câu trả lời..." id="faq-search"
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Danh mục</x-admin.label>
            <x-admin.select name="category" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả danh mục</option>
                @foreach (\App\Models\Faq::categories() as $key => $label)
                <option value="{{ $key }}" @selected ($category===$key)>
                    {{ $label }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2 col-span-2 lg:col-span-4">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Tìm
            </button>
            @if (request()->anyFilled(['q', 'category']))
                <a href="{{ route('admin.faqs.index') }}"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Xóa lọc
                </a>
            @endif
        </div>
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
                    <tr data-mobile-card="faqs" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td data-card-field="sort" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sort</span>
                            {{ $faq->sort_order }}
                        </td>
                        <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Câu hỏi</span>
                            <div class="font-medium text-gray-900">
                                {{ $faq->question }}
                            </div>
                            <div class="text-gray-500 mt-1 text-xs sm:text-sm">
                                {{ \Illuminate\Support\Str::limit($faq->answer, 100) }}
                            </div>
                        </td>
                        <td data-card-field="category" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                            <x-admin.badge class="bg-indigo-50 text-indigo-700">
                                {{ $faq->category_label }}
                            </x-admin.badge>
                        </td>
                        <td data-card-field="state" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                            @if ($faq->is_active)
                            <x-admin.badge
                                class="bg-orange-100 text-orange-800">Hiện</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-gray-100 text-gray-700">Ẩn</x-admin.badge>
                            @endif
                        </td>
                        <td data-card-field="actions" data-card-line="" class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                            <div class="flex items-center gap-2">
                                <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.faqs.edit', $faq)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.faqs.edit', $faq)" icon-only /></span>
                                <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}"
                                    data-confirm="Xoá FAQ #{{ $faq->id }}?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                                    @csrf
                                    @method ('DELETE')
                                    <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                                </form>
                            </div>
                        </div></td>
                    </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        </div>
        <x-admin.pagination :paginator="$faqs" bordered />
        @endif
    </div>
</div>
@endsection