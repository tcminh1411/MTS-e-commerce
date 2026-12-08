{{-- Mẫu giao diện danh sách mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Mã giảm giá')
@section ('page_title', 'Mã giảm giá')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
                Danh sách mã giảm giá
                <span class="text-gray-500">({{ $counts['all'] }})</span>
            </h2>
            <x-admin.create-button :href="route('admin.coupons.create')" label="Thêm mã giảm giá" />
        </div>

        <form
            method="GET"
            action="{{ route('admin.coupons.index') }}"
            class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap"
        >
            @if ($status)
                <x-admin.input type="hidden" name="status" value="{{ $status }}" />
            @endif
            <div class="md:min-w-[220px] w-full flex-1">
                <x-admin.label
                    for="coupon-search"
                    class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    id="coupon-search"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Mã hoặc tên..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <button
                type="submit"
                class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Tìm
            </button>
            @if (request('q'))
                <a
                    href="{{ route('admin.coupons.index', $status ? ['status' => $status] : []) }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm"
                    >Xoá lọc</a
                >
            @endif
        </form>

        {{-- Filter tabs --}}
        <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
            @php
        $tabs = [
            ''         => ['all', 'Tất cả'],
            'active'   => ['active', 'Đang chạy'],
            'inactive' => ['inactive', 'Đã tắt'],
            'expired'  => [null, 'Hết hạn'],
            'upcoming' => [null, 'Sắp chạy'],
        ];
    @endphp
            @foreach ($tabs as $key => [$countKey, $label])
                @php $isActive = ($status ?? '') === $key; @endphp
                <a
                    href="{{ route('admin.coupons.index', array_filter(['status' => $key ?: null, 'q' => request('q') ?: null])) }}"
                    class="px-3 py-1.5 rounded-full border {{ $isActive ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}"
                >
                    {{ $label }}
                    @if ($countKey)
                        <span
                            class="ml-1 {{ $isActive ? 'text-indigo-100' : 'text-gray-500' }} text-xs sm:text-sm"
                            >({{ $counts[$countKey] }})</span
                        >
                    @endif
                </a>
            @endforeach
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
                            class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm"
                        >
                            <tr>
                                <th class="px-3 py-2 w-12">#</th>
                                <th class="px-3 py-2 w-32"><x-admin.sort-button label="Mã" :column="1" /></th>
                                <th class="px-3 py-2"><x-admin.sort-button label="Tên" :column="2" /></th>
                                <th class="px-3 py-2 w-40"><x-admin.sort-button label="Giá trị" :column="3" /></th>
                                <th class="px-3 py-2 w-32 text-center">
                                    Điều kiện
                                </th>
                                <th class="px-3 py-2 w-28 text-center">
                                    <x-admin.sort-button label="Lượt dùng" :column="5" />
                                </th>
                                <th class="px-3 py-2 w-44"><x-admin.sort-button label="Thời gian" :column="6" /></th>
                                <th class="px-3 py-2 w-20 text-center"><x-admin.sort-button label="Bật" :column="7" /></th>
                                <th class="px-3 py-2 w-40">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 align-top md:table-row-group">
                            @foreach ($coupons as $c)
                                @php
                            $now = now();
                            $isExpired = $c->ends_at && $c->ends_at < $now;
                            $isUpcoming = $c->starts_at && $c->starts_at > $now;
                            $isOutOfQuota = $c->usage_limit !== null && $c->used_count >= $c->usage_limit;
                            $isRunning = $c->is_active && !$isExpired && !$isUpcoming && !$isOutOfQuota;
                        @endphp
                                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500"
                                    ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                                        {{ $c->id }}
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                                        <span
                                            class="font-mono font-bold text-indigo-700"
                                            >{{ $c->code }}</span
                                        >
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                        <div class="font-medium text-gray-900">
                                            {{ $c->name }}
                                        </div>
                                        @if ($c->description)
                                            <div
                                                class="text-gray-500 mt-0.5 text-xs sm:text-sm"
                                            >
                                                {{ \Illuminate\Support\Str::limit($c->description, 60) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá trị</span>
                                        @if ($c->type === 'percent')
                                            <x-admin.badge class="bg-yellow-300 text-ink">%</x-admin.badge>
                                            <strong>{{ $c->value }}%</strong>
                                            @if ($c->max_discount_amount)
                                                <div
                                                    class="text-gray-500 text-xs sm:text-sm"
                                                >
                                                    tối đa {{ number_format($c->max_discount_amount, 0, ',', '.') }}đ
                                                </div>
                                            @endif
                                        @else
                                            <x-admin.badge class="bg-neutral-800 text-white">₫</x-admin.badge>
                                            <strong
                                                >{{ number_format($c->value, 0, ',', '.') }}đ</strong
                                            >
                                        @endif
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điều kiện</span>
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
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Lượt dùng</span>
                                        <span
                                            class="font-medium text-gray-800"
                                            >{{ $c->used_count }}</span
                                        >
                                        <span class="text-gray-400"
                                            >/ {{ $c->usage_limit ?? '∞' }}</span
                                        >
                                        <div class="text-gray-500 text-xs sm:text-sm">
                                            {{ $c->usages_count }} giao dịch
                                        </div>
                                    </td>
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 md:whitespace-nowrap text-xs sm:text-sm"
                                    ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thời gian</span>
                                        <div>
                                            BĐ: {{ $c->starts_at?->format('d/m/Y H:i') ?? '-' }}
                                        </div>
                                        <div>
                                            KT: {{ $c->ends_at?->format('d/m/Y H:i') ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Bật</span>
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
                                    <td class="col-span-2 block min-w-0 break-words px-0 py-0 md:col-span-1 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                                        <div class="flex flex-wrap items-center justify-end gap-2 text-xs sm:text-sm">
                                            <x-admin.edit-link :href="route('admin.coupons.edit', $c)" />
                                            <x-admin.action-button
                                                :href="route('admin.coupons.usages', $c)"
                                                label="Lượt dùng"
                                                icon="view"
                                            />
                                            <form
                                                method="POST"
                                                action="{{ route('admin.coupons.destroy', $c) }}"
                                                data-confirm="Xoá mã {{ $c->code }}?"
                                                data-confirm-tone="danger"
                                                data-confirm-ok="Xoá"
                                            >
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
                <div class="p-3 sm:p-4 border-t"><div class="max-w-full overflow-x-auto">{{ $coupons->links() }}</div></div>
            @endif
        </div>
    </div>
@endsection
