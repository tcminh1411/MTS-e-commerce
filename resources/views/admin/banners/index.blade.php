{{-- Mẫu giao diện danh sách banner trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Banner')
@section ('page_title', 'Quản lý Banner')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách banner
            <span class="text-gray-500">({{ $banners->total() }})</span>
        </h2>
        <x-admin.create-button :href="route('admin.banners.create')" label="Thêm banner" />
    </div>

    <form method="GET" action="{{ route('admin.banners.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        @if ($position)
        <x-admin.input type="hidden" name="position" value="{{ $position }}" />
        @endif
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="banner-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="banner-search" type="text" name="q" value="{{ $keyword }}" placeholder="Tiêu đề hoặc liên kết..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Tìm
        </button>
        @if ($keyword !== '')
        <a href="{{ route('admin.banners.index', $position ? ['position' => $position] : []) }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm">
            Xoá lọc
        </a>
        @endif
    </form>

    {{-- Filter tabs --}}
    <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
        <a href="{{ route('admin.banners.index', array_filter(['q' => $keyword ?: null])) }}"
            class="px-3 py-1.5 rounded-full border {{ !$position ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Tất cả
            <span class="ml-1 opacity-75 text-xs sm:text-sm">({{ $counts['all'] }})</span>
        </a>
        @foreach (\App\Models\Banner::POSITIONS as $key => $label)
        @php $active = $position === $key; @endphp
        <a href="{{ route('admin.banners.index', array_filter(['position' => $key, 'q' => $keyword])) }}"
            class="px-3 py-1.5 rounded-full border {{ $active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    <div class="text-gray-500 text-xs sm:text-sm">
        Hiển thị:
        <span class="font-semibold text-green-700">{{ $counts['active'] }}</span>
        · Ẩn:
        <span class="font-semibold text-gray-700">{{ $counts['inactive'] }}</span>
    </div>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        @if ($banners->isEmpty())
        <div class="p-8 text-center text-gray-500">
            Không có banner nào.
        </div>
        @else
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                    <tr>
                        <th class="px-3 py-2 w-16">#</th>
                        <th class="px-3 py-2 w-44">Ảnh</th>
                        <th class="px-3 py-2 w-64"><x-admin.sort-button label="Tiêu đề / Link" :column="2" /></th>
                        <th class="px-3 py-2 w-32 text-center"><x-admin.sort-button label="Vị trí" :column="3" /></th>
                        <th class="px-3 py-2 w-12 text-center"><x-admin.sort-button label="Sort" :column="4" /></th>
                        <th class="px-3 py-2 w-24 text-center">
                            Hiển thị
                        </th>
                        <th class="px-3 py-2 w-40">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($banners as $b)
                    <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                            {{ $b->id }}
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ảnh</span>
                            <img src="{{ $b->image_url }}" alt="{{ $b->title }}"
                                class="w-32 h-12 object-cover rounded-lg sm:rounded-xl border" />
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tiêu đề / Link</span>
                            <div class="font-medium text-gray-900">
                                {{ $b->title ?: '(không tiêu đề)' }}
                            </div>
                            @if ($b->link)
                            <div class="text-gray-500 mt-1 text-xs sm:text-sm">
                                <span class="text-gray-400">Link:</span>
                                <code>{{ $b->link }}</code>
                            </div>
                            @endif
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Vị trí</span>
                            <x-admin.badge class="bg-indigo-50 text-indigo-700">
                                {{ $b->position_label }}
                            </x-admin.badge>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sort</span>
                            {{ $b->sort_order }}
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                            @if ($b->is_active)
                            <x-admin.badge
                                class="bg-orange-100 text-orange-800">Hiện</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-gray-100 text-gray-700">Ẩn</x-admin.badge>
                            @endif
                        </td>
                        <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                            <div class="flex items-center gap-2">
                                <x-admin.edit-link :href="route('admin.banners.edit', $b)" icon-only />
                                <form method="POST" action="{{ route('admin.banners.destroy', $b) }}"
                                    data-confirm="Xoá banner #{{ $b->id }}?" data-confirm-tone="danger" data-confirm-ok="Xoá">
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
        <div class="p-3 sm:p-4 border-t"><div class="max-w-full overflow-x-auto">{{ $banners->links() }}</div></div>
        @endif
    </div>
</div>
@endsection