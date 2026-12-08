@extends('layouts.admin')

@section('content')
{{-- Header --}}
<div class="mb-3 flex flex-col gap-2 sm:mb-6 sm:gap-4 md:flex-row md:items-center md:justify-between">
    <h1 class="font-bold text-base sm:text-xl">Bảng điều khiển Admin</h1>
    <p class="text-gray-500 text-xs sm:text-sm">
        Xin chào, {{ Auth::user()->full_name }} - Vai trò: {{ Auth::user()->getRoleNames()->implode(', ') }}
    </p>
</div>

{{-- ===== BỘ LỌC ===== --}}
<form method="GET"
    class="mb-3 flex flex-col items-stretch gap-2 rounded-lg sm:rounded-xl bg-white px-3 py-3 shadow-sm sm:mb-6 sm:gap-4 sm:px-4 md:flex-row md:flex-wrap md:items-center">
    <x-admin.input type="hidden" name="period" value="custom" />
    <div class="flex w-full flex-col items-start gap-1 md:w-auto md:flex-row md:items-center md:gap-2">
        <x-admin.label class="whitespace-nowrap font-medium text-gray-500 text-xs sm:text-sm">Từ ngày</x-admin.label>
        <x-admin.input type="date" name="from" value="{{ $startDate->format('Y-m-d') }}"
            class="h-10 w-full rounded-lg sm:rounded-xl border border-gray-300 px-3 md:w-44 text-sm" />
    </div>
    <div class="flex w-full flex-col items-start gap-1 md:w-auto md:flex-row md:items-center md:gap-2">
        <x-admin.label class="whitespace-nowrap font-medium text-gray-500 text-xs sm:text-sm">Đến ngày</x-admin.label>
        <x-admin.input type="date" name="to" value="{{ $endDate->format('Y-m-d') }}"
            class="h-10 w-full rounded-lg sm:rounded-xl border border-gray-300 px-3 md:w-44 text-sm" />
    </div>
    <button
        class="h-10 w-full rounded-lg sm:rounded-xl bg-gray-900 px-5 font-medium text-white md:w-auto text-xs sm:text-sm min-h-10 sm:w-auto">Lọc</button>

    <div class="flex w-full flex-col gap-2 md:ml-auto md:w-auto md:flex-row">
        <a href="{{ route('admin.dashboard', ['period' => 'this_month']) }}"
            class="inline-flex min-h-10 w-full items-center justify-center rounded-lg sm:rounded-xl font-medium md:w-32 {{ $period === 'this_month' ? 'bg-indigo-600 text-white' : 'border border-gray-300 hover:bg-gray-50' }} text-xs sm:text-sm">Tháng
            này</a>
        <a href="{{ route('admin.dashboard', ['period' => 'last_month']) }}"
            class="inline-flex min-h-10 w-full items-center justify-center rounded-lg sm:rounded-xl font-medium md:w-32 {{ $period === 'last_month' ? 'bg-indigo-600 text-white' : 'border border-gray-300 hover:bg-gray-50' }} text-xs sm:text-sm">Tháng
            trước</a>
        <a href="{{ route('admin.dashboard', ['period' => 'this_year']) }}"
            class="inline-flex min-h-10 w-full items-center justify-center rounded-lg sm:rounded-xl font-medium md:w-32 {{ $period === 'this_year' ? 'bg-indigo-600 text-white' : 'border border-gray-300 hover:bg-gray-50' }} text-xs sm:text-sm">Năm
            nay</a>
    </div>

    <span class="w-full text-gray-500 md:ml-2 md:w-auto text-xs sm:text-sm">Đang xem: {{ $startDate->format('d/m/Y') }}
        -
        {{ $endDate->format('d/m/Y') }}</span>
</form>

{{-- ===== KPI ===== --}}
<div class="mb-3 grid grid-cols-2 gap-2 sm:mb-6 lg:grid-cols-4 lg:gap-4">
    <div class="rounded-lg border border-orange-200 border-l-4 border-l-orange-600 sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <div class="text-gray-500 text-xs sm:text-sm">Doanh thu (hoàn thành + đã thanh toán)</div>
        <div class="mt-1 font-bold text-orange-800 text-lg sm:text-2xl">{{ number_format($totalRevenue) }} ₫</div>
    </div>
    <div class="rounded-lg border border-red-200 border-l-4 border-l-red-600 sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <div class="text-gray-500 text-xs sm:text-sm">Giá vốn (theo phiếu nhập)</div>
        <div class="mt-1 font-bold text-red-700 text-lg sm:text-2xl">{{ number_format($totalCogs) }} ₫</div>
        <div class="mt-1 text-gray-400 text-xs sm:text-sm">Giá nhập bình quân từ phiếu nhập đã xác nhận</div>
    </div>
    <div class="rounded-lg border border-neutral-300 border-l-4 border-l-neutral-800 sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <div class="text-gray-500 text-xs sm:text-sm">Lợi nhuận</div>
        <div class="mt-1 font-bold {{ $totalProfit >= 0 ? 'text-ink' : 'text-red-600' }} text-lg sm:text-2xl">
            {{ number_format($totalProfit) }} ₫
        </div>
        <div class="mt-1 text-gray-400 text-xs sm:text-sm">Doanh thu - Giá vốn</div>
    </div>
    <div class="rounded-lg border border-yellow-200 border-l-4 border-l-yellow-500 sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <div class="text-gray-500 text-xs sm:text-sm">Tổng đơn hàng</div>
        <div class="mt-1 font-bold text-ink text-lg sm:text-2xl">{{ number_format($totalOrders) }}</div>
        <div class="mt-1 text-gray-400 text-xs sm:text-sm">Hoàn thành + đã thanh toán</div>
    </div>
    <div class="rounded-lg border border-neutral-200 border-l-4 border-l-neutral-500 sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <div class="text-gray-500 text-xs sm:text-sm">Người dùng mới</div>
        <div class="mt-1 font-bold text-ink text-lg sm:text-2xl">{{ number_format($totalUsers) }}</div>
        <div class="mt-1 text-gray-400 text-xs sm:text-sm">Trong kỳ đang xem</div>
    </div>
    <div class="rounded-lg border border-neutral-200 border-l-4 border-l-neutral-400 sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <div class="text-gray-500 text-xs sm:text-sm">Sản phẩm đã bán</div>
        <div class="mt-1 font-bold text-neutral-600 text-lg sm:text-2xl">{{ number_format($totalProductsSold) }}</div>
        <div class="mt-1 text-gray-400 text-xs sm:text-sm">Tổng số lượng (hoàn thành + đã thanh toán)</div>
    </div>
</div>

{{-- ===== 4 BIỂU ĐỒ ===== --}}
<div class="mb-3 grid grid-cols-1 gap-2 sm:mb-6 sm:gap-4 lg:grid-cols-2">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <h3 class="mb-3 font-semibold text-base sm:text-xl">Doanh thu trong kỳ</h3>
        <div style="height: 280px">
            <canvas id="revenueChart" data-labels='@json($revenueLabels)' data-values='@json($revenueData)'
                data-profit='@json($profitData)'></canvas>
        </div>
    </div>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <h3 class="mb-3 font-semibold text-base sm:text-xl">Đơn theo trạng thái</h3>
        <div style="height: 280px">
            <canvas id="statusChart" data-labels='@json($statusLabels)' data-values='@json($statusData)'></canvas>
        </div>
    </div>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <h3 class="mb-3 font-semibold text-base sm:text-xl">Top 5 sản phẩm bán chạy</h3>
        <div style="height: 260px">
            <canvas id="topProductsChart" data-labels='@json($topProductsLabels)'
                data-values='@json($topProductsData)'></canvas>
        </div>
    </div>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
        <h3 class="mb-3 font-semibold text-base sm:text-xl">Người dùng mới trong kỳ</h3>
        <div style="height: 260px">
            <canvas id="newUsersChart" data-labels='@json($userLabels)' data-values='@json($userData)'></canvas>
        </div>
    </div>
</div>

{{-- ===== LOW STOCK ===== --}}
<div class="bg-transparent p-0 shadow-none">
    <h3 class="mb-3 flex items-center gap-2 font-semibold text-base sm:text-xl">
        <x-icon name="warning" class="h-5 w-5 sm:h-6 sm:w-6" /> Sản phẩm sắp hết hàng
    </h3>
    @if ($lowStocks->isEmpty())
    <p class="text-gray-500 text-xs sm:text-sm">Không có sản phẩm nào sắp hết hàng.</p>
    @else
    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                <tr>
                    <th class="px-4 py-3"><x-admin.sort-button label="Sản phẩm" :column="0" /></th>
                    <th class="px-4 py-3">Phân loại</th>
                    <th class="px-4 py-3">Kho</th>
                    <th class="px-4 py-3 text-right">Tồn</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group text-xs sm:text-sm">
                @foreach ($lowStocks as $inv)
                <tr
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                    <td data-sort-value="{{ $inv->variant?->product?->name ?? '(đã xoá)' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                        {{ $inv->variant?->product?->name ?? '(đã xoá)' }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Phân loại</span>
                        {{ $inv->variant?->display_name }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kho</span>
                        {{ $inv->warehouse?->name }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-semibold text-red-600 md:text-right">
                        <span class="mb-1 block font-normal text-gray-500 md:hidden text-xs sm:text-sm">Tồn</span>
                        {{ $inv->quantity }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </x-admin.table>
    </div>
    @endif
</div>

{{-- ===== Chart.js ===== --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function() {
    const readData = (id) => {
        const el = document.getElementById(id);
        if (!el) return null;
        return {
            el,
            labels: JSON.parse(el.dataset.labels || '[]'),
            values: JSON.parse(el.dataset.values || '[]'),
            profit: JSON.parse(el.dataset.profit || '[]'),
            profit: JSON.parse(el.dataset.profit || '[]'),
        };
    };

    const rev = readData('revenueChart');
    if (rev) {
        new Chart(rev.el, {
            type: 'line',
            data: {
                labels: rev.labels,
                datasets: [{
                        label: 'Doanh thu (₫)',
                        data: rev.values,
                        borderColor: 'rgb(194,65,12)',
                        backgroundColor: 'rgba(194,65,12,0.1)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Lợi nhuận (₫)',
                        data: rev.profit,
                        borderColor: 'rgb(23,23,23)',
                        backgroundColor: 'rgba(23,23,23,0.1)',
                        fill: true,
                        tension: 0.3
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (v) => Number(v).toLocaleString('vi-VN')
                        }
                    }
                },
            },
        });
    }

    const st = readData('statusChart');
    if (st) {
        new Chart(st.el, {
            type: 'doughnut',
            data: {
                labels: st.labels,
                datasets: [{
                    data: st.values,
                    // Mỗi trạng thái một màu riêng, tách xa nhau để không nhầm "đã xác nhận" với "đã hủy".
                    backgroundColor: ['#9a3412', '#fdba74', '#f97316', '#262626',
                        '#b91c1c'
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            },
        });
    }

    const tp = readData('topProductsChart');
    if (tp) {
        new Chart(tp.el, {
            type: 'bar',
            data: {
                labels: tp.labels,
                datasets: [{
                    label: 'Số lượng bán',
                    data: tp.values,
                    backgroundColor: 'rgb(194,65,12)',
                    borderRadius: 4,
                    maxBarThickness: 28
                }]
            },
            options: {
                // Thanh ngang + cắt ngắn tên dài để biểu đồ không bị lệch; tên đầy đủ hiện khi rê chuột.
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            title: (items) => tp.labels[items[0].dataIndex]
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    },
                    y: {
                        ticks: {
                            callback(value) {
                                const label = this.getLabelForValue(value);
                                return label.length > 22 ? label.slice(0, 21) + '…' : label;
                            }
                        }
                    }
                }
            },
        });
    }

    const nu = readData('newUsersChart');
    if (nu) {
        new Chart(nu.el, {
            type: 'line',
            data: {
                labels: nu.labels,
                datasets: [{
                    label: 'Người dùng mới',
                    data: nu.values,
                    borderColor: 'rgb(23,23,23)',
                    backgroundColor: 'rgba(23,23,23,0.1)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            },
        });
    }
})();
</script>
@endsection