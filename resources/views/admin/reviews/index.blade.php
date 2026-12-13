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

    <div class="min-w-0 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <x-admin.filter-panel :fields="['visibility', 'rating', 'date_from', 'date_to']" placeholder="Tìm theo sản phẩm / user..." input-id="review-search">
            <x-admin.list-filter name="visibility" label="Hiển thị"
                :options="['visible' => 'Đang hiện ('.$counts['visible'].')', 'hidden' => 'Đã ẩn ('.$counts['hidden'].')']" />
            <x-admin.list-filter name="rating" label="Số sao" :options="['5' => '5 sao', '4' => '4 sao', '3' => '3 sao', '2' => '2 sao', '1' => '1 sao']" />
            <x-admin.list-filter name="date_from" label="Ngày đánh giá từ" kind="date" />
            <x-admin.list-filter name="date_to" label="Đến ngày" kind="date" />
        </x-admin.filter-panel>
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
                            Sản phẩm
                        </th>
                        <th class="px-3 py-2">
                            Người viết
                        </th>
                        <th class="px-3 py-2">
                            <x-admin.sort-button label="Sao" :column="3" />
                        </th>
                        <th class="px-3 py-2">Nội dung</th>
                        <th class="px-3 py-2">
                            Hiển thị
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