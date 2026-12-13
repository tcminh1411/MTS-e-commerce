{{-- Mẫu giao diện danh sách mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Mã giảm giá')
@section ('page_title', 'Mã giảm giá')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách mã giảm giá" :count="$counts['all']"
        :create-href="route('admin.coupons.create')" create-label="Thêm mã giảm giá" />

    <div class="min-w-0 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <x-admin.filter-panel :fields="['status', 'discount_type', 'quota']" placeholder="Mã hoặc tên..." input-id="coupon-search">
            <x-admin.list-filter name="status" label="Trạng thái"
                :options="['active' => 'Đang chạy ('.$counts['active'].')', 'inactive' => 'Đã tắt ('.$counts['inactive'].')', 'expired' => 'Hết hạn', 'upcoming' => 'Sắp chạy']" />
            <x-admin.list-filter name="discount_type" label="Loại giảm" :options="['fixed' => 'Số tiền', 'percent' => 'Phần trăm']" />
            <x-admin.list-filter name="quota" label="Lượt dùng" :options="['exhausted' => 'Hết lượt', 'available' => 'Còn lượt']" />
        </x-admin.filter-panel>
    </div>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        @if ($coupons->isEmpty())
        <div class="p-8 text-center text-gray-500">
            Không có mã giảm giá nào.
        </div>
        @else
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full text-xs sm:text-sm">
                <thead
                    class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                    <tr>
                        <th class="px-3 py-2 w-12">#</th>
                        <th class="px-3 py-2 w-32">
                            <x-admin.sort-button label="Mã" :column="1" />
                        </th>
                        <th class="px-3 py-2">
                            Tên
                        </th>
                        <th class="px-3 py-2 w-40">
                            <x-admin.sort-button label="Giá trị" :column="3" />
                        </th>
                        <th class="px-3 py-2 w-32 text-center">
                            Điều kiện
                        </th>
                        <th class="px-3 py-2 w-28 text-center">
                            <x-admin.sort-button label="Lượt dùng" :column="5" />
                        </th>
                        <th class="px-3 py-2 w-44">
                            <x-admin.sort-button label="Thời gian" :column="6" />
                        </th>
                        <th class="px-3 py-2 w-20 text-center">
                            Bật
                        </th>
                        <th class="px-3 py-2 w-40">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 align-top md:table-row-group">
                    @foreach ($coupons as $c)
                    @php
                    $now = now();
                    $isExpired = $c->ends_at && $c->ends_at < $now; $isUpcoming=$c->starts_at && $c->starts_at > $now;
                        $isOutOfQuota = $c->usage_limit !== null && $c->used_count >= $c->usage_limit;
                        $isRunning = $c->is_active && !$isExpired && !$isUpcoming && !$isOutOfQuota;
                        @endphp
                        <tr data-mobile-card="coupons"
                            class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td data-card-field="id"
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                                {{ $c->id }}
                            </td>
                            <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                                <span class="font-mono font-bold text-indigo-700">{{ $c->code }}</span>
                            </td>
                            <td data-card-field="summary" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                <div class="font-medium text-gray-900">
                                    {{ $c->name }}
                                </div>
                                @if ($c->description)
                                <div class="text-gray-500 mt-0.5 text-xs sm:text-sm">
                                    {{ \Illuminate\Support\Str::limit($c->description, 60) }}
                                </div>
                                @endif
                            </td>
                            <td data-card-field="discount" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá trị</span>
                                @if ($c->type === 'percent')
                                <x-admin.badge class="bg-yellow-300 text-ink">%</x-admin.badge>
                                <strong>{{ $c->value }}%</strong>
                                @if ($c->max_discount_amount)
                                <div class="text-gray-500 text-xs sm:text-sm">
                                    tối đa {{ number_format($c->max_discount_amount, 0, ',', '.') }}đ
                                </div>
                                @endif
                                @else
                                <x-admin.badge class="bg-neutral-800 text-white">₫</x-admin.badge>
                                <strong>{{ number_format($c->value, 0, ',', '.') }}đ</strong>
                                @endif
                            </td>
                            <td data-card-field="conditions"
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-xs sm:text-sm">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điều kiện</span>
                                @if ($c->min_order_amount > 0)
                                <div>
                                    Từ {{ number_format($c->min_order_amount, 0, ',', '.') }}đ
                                </div>
                                @else
                                <div class="text-gray-400">
                                    Không
                                </div>
                                @endif
                                @if ($c->usage_limit_per_user)
                                <div class="text-gray-500">
                                    / {{ $c->usage_limit_per_user }} lượt/user
                                </div>
                                @endif
                            </td>
                            <td data-card-field="usage"
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Lượt dùng</span>
                                <span class="font-medium text-gray-800">{{ $c->used_count }}</span>
                                <span class="text-gray-400">/ {{ $c->usage_limit ?? '∞' }}</span>
                                <div class="text-gray-500 text-xs sm:text-sm">
                                    {{ $c->usages_count }} giao dịch
                                </div>
                            </td>
                            <td data-card-field="period"
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 md:whitespace-nowrap text-xs sm:text-sm">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thời gian</span>
                                <div>
                                    BĐ: {{ $c->starts_at?->format('d/m/Y H:i') ?? '-' }}
                                </div>
                                <div>
                                    KT: {{ $c->ends_at?->format('d/m/Y H:i') ?? '-' }}
                                </div>
                            </td>
                            <td data-card-field="state"
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Bật</span>
                                @if ($isRunning)
                                <x-admin.badge class="bg-neutral-800 text-white">Chạy</x-admin.badge>
                                @elseif ($isExpired)
                                <x-admin.badge class="bg-red-100 text-red-800">Hết hạn</x-admin.badge>
                                @elseif ($isUpcoming)
                                <x-admin.badge class="bg-yellow-300 text-ink">Sắp chạy</x-admin.badge>
                                @elseif ($isOutOfQuota)
                                <x-admin.badge class="bg-orange-100 text-orange-800">Hết lượt</x-admin.badge>
                                @else
                                <x-admin.badge class="bg-gray-100 text-gray-600">Tắt</x-admin.badge>
                                @endif
                            </td>
                            <td data-card-field="actions" data-card-line=""
                                class="col-span-2 block min-w-0 break-words px-0 py-0 md:col-span-1 md:table-cell md:px-4 md:py-3 md:min-w-0">
                                <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                                <div class="flex flex-wrap items-center justify-end gap-2 text-xs sm:text-sm md:grid md:grid-cols-2 md:min-w-[180px] md:[&>a]:w-full md:[&>a]:justify-center md:[&>form>button]:w-full md:[&>form>button]:justify-center md:[&>a:nth-child(2)]:col-span-2 md:[&>a:nth-child(2)]:order-first">
                                    <x-admin.edit-link :href="route('admin.coupons.edit', $c)" />
                                    <x-admin.action-button :href="route('admin.coupons.usages', $c)" label="Lượt dùng"
                                        icon="view" />
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $c) }}"
                                        data-confirm="Xoá mã {{ $c->code }}?" data-confirm-tone="danger"
                                        data-confirm-ok="Xoá">
                                        @csrf
                                        @method ('DELETE')
                                        <x-admin.delete-button />
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                </tbody>
            </x-admin.table>
        </div>
        <x-admin.pagination :paginator="$coupons" bordered />
        @endif
    </div>
</div>
@endsection