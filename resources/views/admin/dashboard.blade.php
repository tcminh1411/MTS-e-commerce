@extends('layouts.admin')

@section('content')
{{-- Header --}}
<div class="mb-3 flex flex-col gap-2 sm:mb-6 sm:gap-4 md:flex-row md:items-center md:justify-between">
    <h1 class="font-bold text-lg sm:text-2xl text-gray-900">Bảng điều khiển Admin</h1>
    <p class="text-gray-700 text-xs sm:text-sm">
        Xin chào, <span class="font-medium">{{ Auth::user()->full_name }}</span> - Vai trò:
        {{ Auth::user()->getRoleNames()->implode(', ') }}
    </p>
</div>

{{-- ===== BỘ LỌC ===== --}}
<form method="GET"
    class="mb-3 flex flex-col items-stretch gap-3 rounded-lg sm:rounded-xl bg-white px-3 py-3 shadow-sm sm:mb-6 sm:px-4 md:flex-row md:flex-wrap md:items-center">
    <x-admin.sort-fields />
    <x-admin.input type="hidden" name="period" value="custom" />

    <div class="grid grid-cols-2 gap-2 md:contents [&>div]:min-w-0 [&_input]:min-w-0">
    <x-admin.date-filter-field label="Từ ngày" name="from" value="{{ $startDate->format('Y-m-d') }}" />

    <x-admin.date-filter-field label="Đến ngày" name="to" value="{{ $endDate->format('Y-m-d') }}" />
    </div>

    <button
        class="h-10 w-full rounded-lg sm:rounded-xl bg-gray-900 px-5 font-medium text-white md:w-auto text-xs sm:text-sm min-h-10 sm:w-auto hover:bg-gray-800 transition-colors">Lọc</button>

    <div class="grid w-full grid-cols-2 gap-2 md:ml-auto md:flex md:w-auto md:flex-wrap">
        <x-admin.filter-button href="{{ route('admin.dashboard', ['period' => 'custom', 'from' => now()->startOfMonth()->subMonths(11)->toDateString(), 'to' => today()->toDateString()]) }}"
            :active="$period === 'custom' && $startDate->isSameDay(now()->startOfMonth()->subMonths(11)) && $endDate->isToday()">12 tháng qua</x-admin.filter-button>
        <x-admin.filter-button href="{{ route('admin.dashboard', ['period' => 'this_month']) }}"
            :active="$period === 'this_month'">Tháng này</x-admin.filter-button>
        <x-admin.filter-button href="{{ route('admin.dashboard', ['period' => 'last_month']) }}"
            :active="$period === 'last_month'">Tháng trước</x-admin.filter-button>
        <x-admin.filter-button href="{{ route('admin.dashboard', ['period' => 'this_year']) }}"
            :active="$period === 'this_year'">Năm nay</x-admin.filter-button>
    </div>

    <span class="w-full text-gray-600 text-center md:ml-2 md:w-auto text-xs sm:text-sm">Đang xem: <span
            class="font-medium">{{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}</span></span>
</form>

{{-- ===== KPI ===== --}}
<div class="mb-3 grid grid-cols-2 gap-2 sm:mb-6 md:grid-cols-3 lg:grid-cols-6 lg:gap-4">
    <x-admin.kpi-card title="Doanh thu" value="{{ number_format($totalRevenue) }} ₫" accentColor="bg-orange-600"
        valueColor="text-orange-900" description="Hoàn thành + đã thanh toán" />

    <x-admin.kpi-card title="Giá vốn" value="{{ number_format($totalCogs) }} ₫"
        description="Giá nhập bình quân từ phiếu nhập" accentColor="bg-rose-600" valueColor="text-rose-900" />

    <x-admin.kpi-card title="Lợi nhuận" value="{{ number_format($totalProfit) }} ₫" description="Doanh thu - Giá vốn"
        accentColor="bg-amber-500" valueColor="{{ $totalProfit >= 0 ? 'text-amber-900' : 'text-red-700' }}" />

    <x-admin.kpi-card title="Tổng đơn hàng" value="{{ number_format($totalOrders) }}"
        description="Hoàn thành + đã thanh toán" accentColor="bg-gray-700" valueColor="text-gray-900" />

    <x-admin.kpi-card title="Người dùng mới" value="{{ number_format($totalUsers) }}" description="Trong kỳ đang xem"
        accentColor="bg-gray-500" valueColor="text-gray-800" />

    <x-admin.kpi-card title="Sản phẩm đã bán" value="{{ number_format($totalProductsSold) }}"
        description="Tổng số lượng bán ra" accentColor="bg-gray-400" valueColor="text-gray-800" />
</div>

{{-- ===== 4 BIỂU ĐỒ ===== --}}
<div class="mb-3 grid grid-cols-1 gap-2 sm:mb-6 sm:gap-4 lg:grid-cols-2">
    <x-admin.chart-card title="Doanh thu trong kỳ">
        <canvas id="revenueChart" data-labels='@json($revenueLabels)' data-values='@json($revenueData)'
            data-profit='@json($profitData)'></canvas>
    </x-admin.chart-card>

    <x-admin.chart-card title="Đơn theo trạng thái">
        <canvas id="statusChart" data-labels='@json($statusLabels)' data-values='@json($statusData)'></canvas>
    </x-admin.chart-card>

    <x-admin.chart-card title="Top 5 sản phẩm bán chạy" height="260px">
        <canvas id="topProductsChart" data-labels='@json($topProductsLabels)'
            data-values='@json($topProductsData)'></canvas>
    </x-admin.chart-card>

    <x-admin.chart-card title="Người dùng mới trong kỳ" height="260px">
        <canvas id="newUsersChart" data-labels='@json($userLabels)' data-values='@json($userData)'></canvas>
    </x-admin.chart-card>
</div>

{{-- ===== LOW STOCK ===== --}}
<div class="bg-transparent p-0 shadow-none">
    <h2 class="mb-3 flex items-center gap-2 font-semibold text-gray-900 text-base sm:text-xl">
        <x-icon name="warning" class="h-5 w-5 sm:h-6 sm:w-6 text-yellow-600" /> Sản phẩm sắp hết hàng
    </h2>
    @if ($lowStocks->isEmpty())
    <p class="text-gray-600 text-xs sm:text-sm">Không có sản phẩm nào sắp hết hàng.</p>
    @else
    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full text-xs sm:text-sm">
            <thead
                class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-700 text-xs sm:text-sm font-semibold">
                <tr>
                    <th class="px-4 py-3">
                        <x-admin.sort-button label="Sản phẩm" :column="0" />
                    </th>
                    <th class="px-4 py-3">Phân loại</th>
                    <th class="px-4 py-3">Kho</th>
                    <th class="px-4 py-3 text-right">Tồn</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group text-xs sm:text-sm">
                @foreach ($lowStocks as $inv)
                <tr
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                    <td data-sort-value="{{ $inv->variant?->product?->name ?? '(đã xoá)' }}"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-900">
                        <span class="mb-1 block text-gray-600 md:hidden text-xs sm:text-sm font-normal">Sản phẩm</span>
                        {{ $inv->variant?->product?->name ?? '(đã xoá)' }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-700">
                        <span class="mb-1 block text-gray-600 md:hidden text-xs sm:text-sm">Phân loại</span>
                        {{ $inv->variant?->display_name }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-700">
                        <span class="mb-1 block text-gray-600 md:hidden text-xs sm:text-sm">Kho</span>
                        {{ $inv->warehouse?->name }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-semibold text-red-700 md:text-right">
                        <span class="mb-1 block font-normal text-gray-600 md:hidden text-xs sm:text-sm">Tồn</span>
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
                        backgroundColor: ['#ffedd5', '#fdba74', '#f97316', '#c2410c', '#7c2d12'],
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
            // Lấy context của canvas để tạo gradient
            const ctx = tp.el.getContext('2d');
            // Tạo gradient ngang (từ trái sang phải)
            const gradient = ctx.createLinearGradient(0, 0, 400, 0);
            gradient.addColorStop(0, '#fb923c'); // Màu cam nhạt (đầu cột)
            gradient.addColorStop(1, '#c2410c'); // Màu cam đậm (cuối   cột)
            new Chart(tp.el, {
                type: 'bar',
                data: {
                    labels: tp.labels,
                    datasets: [{
                        label: 'Số lượng bán',
                        data: tp.values,
                        backgroundColor: gradient,
                        borderRadius: 4,
                        maxBarThickness: 28
                    }]
                },
                options: {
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