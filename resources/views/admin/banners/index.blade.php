{{-- Mẫu giao diện danh sách banner trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Banner')
@section ('page_title', 'Quản lý Banner')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách banner" :count="$banners->total()"
        :create-href="route('admin.banners.create')" create-label="Thêm banner" />

    <form method="GET" action="{{ route('admin.banners.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-4 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        @if ($position)
        <x-admin.input type="hidden" name="position" value="{{ $position }}" />
        @endif
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label for="banner-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm
            </x-admin.label>
            <x-admin.input id="banner-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="Tiêu đề hoặc liên kết..."
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Tìm
            </button>
            @if (request()->anyFilled(['q']))
                <a href="{{ route('admin.banners.index', $position ? ['position' => $position] : []) }}"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Xóa lọc
                </a>
            @endif
        </div>
    </form>

    {{-- Filter tabs --}}
    <div class="grid grid-cols-3 gap-2 text-xs
            [&>a]:flex [&>a]:items-center [&>a]:justify-center [&>a]:text-center
            sm:flex sm:flex-wrap sm:items-center sm:text-sm">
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

    <div class="flex items-center justify-start gap-1 text-gray-500 text-xs sm:text-sm">
        Hiển thị:
        <span class=" font-semibold text-green-700">{{ $counts['active'] }}</span>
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
                <thead
                    class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                    <tr>
                        <th class="px-3 py-2 w-16">#</th>
                        <th class="px-3 py-2 w-44">Ảnh</th>
                        <th class="px-3 py-2 w-64">
                            <x-admin.sort-button label="Tiêu đề / Link" :column="2" />
                        </th>
                        <th class="px-3 py-2 w-32 text-center">
                            <x-admin.sort-button label="Vị trí" :column="3" />
                        </th>
                        <th class="px-3 py-2 w-12 text-center">
                            <x-admin.sort-button label="Sort" :column="4" />
                        </th>
                        <th class="px-3 py-2 w-24 text-center">
                            Hiển thị
                        </th>
                        <th class="px-3 py-2 w-40">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($banners as $b)
                    <tr data-mobile-card="banners"
                        class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td data-card-field="id"
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                            {{ $b->id }}
                        </td>
                        <td data-card-field="photo" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                                class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ảnh</span>
                            <img src="{{ $b->image_url }}" alt="{{ $b->title }}"
                                class="w-32 h-12 object-cover rounded-lg sm:rounded-xl border" />
                        </td>
                        <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                                class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tiêu đề / Link</span>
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
                        <td data-card-field="position" data-card-line=""
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Vị trí</span>
                            <x-admin.badge class="bg-indigo-50 text-indigo-700">
                                {{ $b->position_label }}
                            </x-admin.badge>
                        </td>
                        <td data-card-field="sort"
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sort</span>
                            {{ $b->sort_order }}
                        </td>
                        <td data-card-field="state" data-card-line=""
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                            @if ($b->is_active)
                            <x-admin.badge class="bg-orange-100 text-orange-800">Hiện</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-gray-100 text-gray-700">Ẩn</x-admin.badge>
                            @endif
                        </td>
                        <td data-card-field="actions" data-card-line=""
                            class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                            <div class="flex justify-end gap-1">
                                <div class="flex items-center gap-2">
                                    <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.banners.edit', $b)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.banners.edit', $b)" icon-only /></span>
                                    <form method="POST" action="{{ route('admin.banners.destroy', $b) }}"
                                        data-confirm="Xoá banner #{{ $b->id }}?" data-confirm-tone="danger"
                                        data-confirm-ok="Xoá">
                                        @csrf
                                        @method ('DELETE')
                                        <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        </div>
        <x-admin.pagination :paginator="$banners" bordered />
        @endif
    </div>
</div>
@endsection