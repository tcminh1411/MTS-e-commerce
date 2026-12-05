{{-- Lịch sử vẫn hiển thị nếu tài khoản hoặc đơn hàng liên kết không còn. --}}
@extends ('layouts.admin')

@section ('title', 'Lượt dùng mã ' . $coupon->code)
@section ('page_title', 'Lượt dùng mã ' . $coupon->code)

@section ('content')
    <div class="mb-3 sm:mb-6 flex gap-2 sm:gap-3 flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-bold text-base sm:text-xl">
                Lượt dùng mã
                <span
                    class="font-mono text-indigo-700"
                    >{{ $coupon->code }}</span
                >
            </h1>
            <p class="text-gray-500 text-xs sm:text-sm">
                {{ $coupon->name }} - tổng {{ $coupon->usages()->count() }} lượt
            </p>
        </div>
        <x-admin.edit-link :href="route('admin.coupons.edit', $coupon)" />
    </div>

    <div class="overflow-visible bg-transparent">
        @if ($usages->isEmpty())
            <div class="p-8 text-center text-gray-500">
                Chưa có lượt dùng nào.
            </div>
        @else
            <x-admin.table class="w-full text-xs sm:text-sm">
                <thead
                    class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm"
                >
                    <tr>
                        <th class="px-4 py-2 w-12">#</th>
                        <th class="px-4 py-2">Người dùng</th>
                        <th class="px-4 py-2 w-40">Mã đơn</th>
                        <th class="px-4 py-2 w-32 text-right">Tổng đơn</th>
                        <th class="px-4 py-2 w-32">Trạng thái</th>
                        <th class="px-4 py-2 w-40">Ngày dùng</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($usages as $u)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                                {{ $u->id }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Người dùng</span>
                                <div class="font-medium">
                                    {{ $u->user?->full_name ?? 'Guest' }}
                                </div>
                                <div class="text-gray-500 text-xs sm:text-sm">
                                    {{ $u->user?->email ?? '-' }}
                                </div>
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã đơn</span>
                                @if ($u->order)
                                    <a
                                        href="{{ route('admin.orders.show', $u->order) }}"
                                        class="font-mono text-indigo-600 hover:underline"
                                    >
                                        {{ $u->order->order_number }}
                                    </a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng đơn</span>
                                {{ $u->order ? number_format($u->order->total, 0, ',', '.') . 'đ' : '-' }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                @if ($u->order)
                                    <span
                                        class="text-xs sm:text-sm"
                                        >{{ $u->order->status }}</span
                                    >
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 md:whitespace-nowrap text-xs sm:text-sm"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày dùng</span>
                                {{ $u->used_at?->format('d/m/Y H:i') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
            <div class="p-3 sm:p-4 border-t"><div class="max-w-full overflow-x-auto">{{ $usages->links() }}</div></div>
        @endif
    </div>
@endsection
