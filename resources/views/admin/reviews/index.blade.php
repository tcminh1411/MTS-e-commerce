{{-- Mẫu giao diện danh sách đánh giá trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Đánh giá')
@section ('page_title', 'Đánh giá sản phẩm')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách đánh giá sản phẩm
            <span class="text-gray-500">({{ $counts['all'] }})</span>
        </h2>
    </div>

    <form method="GET" action="{{ route('admin.reviews.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-4 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label for="review-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm
            </x-admin.label>
            <x-admin.input type="text" name="q" value="{{ $search }}" placeholder="Tìm theo sản phẩm / user..."
                id="review-search"
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        @if ($visibility)
        <x-admin.input type="hidden" name="visibility" value="{{ $visibility }}" />
        @endif
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Tìm
            </button>
            @if (request()->anyFilled(['q']))
                <a href="{{ route('admin.reviews.index', $visibility ? ['visibility' => $visibility] : []) }}"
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
        @php
        $tabs = [
        '' => ['all', 'Tất cả'],
        'visible' => ['visible', 'Đang hiển thị'],
        'hidden' => ['hidden', 'Đã ẩn'],
        ];
        @endphp
        @foreach ($tabs as $key => [$countKey, $label])
        @php $active = ($visibility ?? '') === $key; @endphp
        <a href="{{ route('admin.reviews.index', array_filter(['visibility' => $key ?: null, 'q' => $search ?: null])) }}"
            class="px-3 py-1.5 rounded-full border {{ $active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            {{ $label }}
            <span class="ml-1 {{ $active ? 'text-indigo-100' : 'text-gray-500' }} text-xs sm:text-sm">
                ({{ $counts[$countKey] }})
            </span>
        </a>
        @endforeach
    </div>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        @if ($reviews->isEmpty())
        <div class="p-8 text-center text-gray-500">
            Không có đánh giá nào.
        </div>
        @else
        <div class="max-w-full overflow-x-auto">
            <x-admin.table class="w-full md:min-w-[960px] md:table-fixed text-xs sm:text-sm">
                <colgroup>
                    <col class="md:w-[5%]" />
                    <col class="md:w-[17%]" />
                    <col class="md:w-[15%]" />
                    <col class="md:w-[12%]" />
                    <col class="md:w-[27%]" />
                    <col class="md:w-[11%]" />
                    <col class="md:w-[13%]" />
                </colgroup>
                <thead
                    class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                    <tr>
                        <th class="px-3 py-2">#</th>
                        <th class="px-3 py-2">
                            <x-admin.sort-button label="Sản phẩm" :column="1" />
                        </th>
                        <th class="px-3 py-2">
                            <x-admin.sort-button label="Người viết" :column="2" />
                        </th>
                        <th class="px-3 py-2">
                            <x-admin.sort-button label="Sao" :column="3" />
                        </th>
                        <th class="px-3 py-2">Nội dung</th>
                        <th class="px-3 py-2">
                            <x-admin.sort-button label="Hiển thị" :column="5" />
                        </th>
                        <th class="px-3 py-2">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 align-top md:table-row-group">
                    @foreach ($reviews as $rv)
                    <tr data-mobile-card="reviews"
                        class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td data-card-field="id"
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                            {{ $rv->id }}
                        </td>
                        <td data-card-field="title" data-sort-value="{{ $rv->product?->name ?? '(đã xoá)' }}"
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                                class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                            <div class="font-medium text-gray-900">
                                {{ $rv->product?->name ?? '(đã xoá)' }}
                            </div>
                            <div class="text-gray-500 text-xs sm:text-sm">
                                Đơn:
                                <span class="font-mono">{{ $rv->order?->order_number }}</span>
                            </div>
                        </td>
                        <td data-card-field="author" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                                class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Người viết</span>
                            <div class="font-medium">
                                {{ $rv->user?->full_name ?? '(ẩn danh)' }}
                            </div>
                            <div class="text-gray-500 text-xs sm:text-sm">
                                {{ $rv->user?->email }}
                            </div>
                        </td>
                        <td data-card-field="rating"
                            class="col-span-2 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:whitespace-normal text-yellow-500">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sao</span>
                            <x-rating-stars :rating="$rv->rating" class="align-middle" />
                            <span class="text-gray-500 text-xs sm:text-sm">({{ $rv->rating }}/5)</span>
                        </td>
                        <td data-card-field="comment"
                            class="col-span-2 block min-w-0 px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-700">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Nội dung</span>
                            <div class="whitespace-normal break-words">
                                {{ \Illuminate\Support\Str::limit($rv->comment, 120) ?: '-' }}
                            </div>
                        </td>
                        <td data-card-field="state" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                                class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                            <span
                                class="inline-block rounded-lg sm:rounded-xl px-2 py-0.5 font-medium {{ $rv->is_visible ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm">
                                {{ $rv->is_visible ? 'Đang hiển thị' : 'Đã ẩn' }}
                            </span>
                        </td>
                        <td data-card-field="actions" data-card-line=""
                            class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                            <div class="flex justify-end gap-1">
                                <form method="POST"
                                    action="{{ route($rv->is_visible ? 'admin.reviews.hide' : 'admin.reviews.show', $rv) }}">
                                    @csrf
                                    @method ('PATCH')
                                    <button
                                        class="rounded-lg sm:rounded-xl px-3 py-1 font-medium whitespace-nowrap {{ $rv->is_visible ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }} text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                                        {{ $rv->is_visible ? 'Ẩn đánh giá' : 'Hiện đánh giá' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        </div>
        <x-admin.pagination :paginator="$reviews" bordered />
        @endif
    </div>
</div>
@endsection