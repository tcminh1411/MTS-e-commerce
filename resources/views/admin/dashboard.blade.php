@extends('layouts.admin')

@section('content')
{{-- Header --}}
<div class="mb-4 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
    <h1 class="text-2xl font-bold">Bảng điều khiển Admin</h1>
    <p class="text-sm text-gray-500">
        Xin chào, {{ Auth::user()->full_name }} - Vai trò: {{ Auth::user()->getRoleNames()->implode(', ') }}
    </p>
</div>

{{-- ===== BỘ LỌC - canh đều, cao bằng nhau ===== --}}
<form method="GET" class="flex flex-wrap items-center gap-3 bg-white rounded-xl shadow-sm px-4 py-3 mb-6">
    <input type="hidden" name="period" value="custom">
    <div class="flex items-center gap-2">
        <label class="text-sm text-gray-500 whitespace-nowrap">Từ ngày</label>
        <input type="date" name="from" value="{{ $startDate->format('Y-m-d') }}"
            class="h-10 w-44 border border-gray-300 rounded-lg px-3 text-sm">
    </div>
    <div class="flex items-center gap-2">
        <label class="text-sm text-gray-500 whitespace-nowrap">Đến ngày</label>
        <input type="date" name="to" value="{{ $endDate->format('Y-m-d') }}"
            class="h-10 w-44 border border-gray-300 rounded-lg px-3 text-sm">
    </div>
    <button class="h-10 px-5 rounded-lg bg-gray-900 text-white text-sm font-medium">Lọc</button>

    <div class="flex items-center gap-2 ml-auto">
        <a href="{{ route('admin.dashboard', ['period' => 'this_month']) }}"
            class="h-10 w-32 inline-flex items-center justify-center rounded-lg text-sm font-medium {{ $period === 'this_month' ? 'bg-indigo-600 text-white' : 'border border-gray-300 hover:bg-gray-50' }}">Tháng
            này</a>
        <a href="{{ route('admin.dashboard', ['period' => 'last_month']) }}"
            class="h-10 w-32 inline-flex items-center justify-center rounded-lg text-sm font-medium {{ $period === 'last_month' ? 'bg-indigo-600 text-white' : 'border border-gray-300 hover:bg-gray-50' }}">Tháng
            trước</a>
        <a href="{{ route('admin.dashboard', ['period' => 'this_year']) }}"
            class="h-10 w-32 inline-flex items-center justify-center rounded-lg text-sm font-medium {{ $period === 'this_year' ? 'bg-indigo-600 text-white' : 'border border-gray-300 hover:bg-gray-50' }}">Năm
            nay</a>
    </div>

    <span class="w-full sm:w-auto text-sm text-gray-500 sm:ml-2">Đang xem: {{ $startDate->format('d/m/Y') }} -
        {{ $endDate->format('d/m/Y') }}</span>
</form>

{{-- ===== KPI - gộp 1 lưới duy nhất, không còn trùng ===== --}}
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="text-sm text-gray-500">Doanh thu (hoàn thành + đã thanh toán)</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($totalRevenue) }} ₫</div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="text-sm text-gray-500">Giá vốn (theo phiếu nhập)</div>
        <div class="text-2xl font-bold text-red-500 mt-1">{{ number_format($totalCogs) }} ₫</div>
        <div class="text-xs text-gray-400 mt-1">Giá nhập bình quân từ phiếu nhập đã xác nhận</div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="text-sm text-gray-500">Lợi nhuận</div>
        <div class="text-2xl font-bold {{ $totalProfit >= 0 ? 'text-emerald-600' : 'text-red-600' }} mt-1">
            {{ number_format($totalProfit) }} ₫
        </div>
        <div class="text-xs text-gray-400 mt-1">Doanh thu - Giá vốn</div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="text-sm text-gray-500">Tổng đơn hàng</div>
        <div class="text-2xl font-bold text-blue-600 mt-1">{{ number_format($totalOrders) }}</div>
        <div class="text-xs text-gray-400 mt-1">Hoàn thành + đã thanh toán</div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="text-sm text-gray-500">Người dùng mới</div>
        <div class="text-2xl font-bold text-purple-600 mt-1">{{ number_format($totalUsers) }}</div>
        <div class="text-xs text-gray-400 mt-1">Trong kỳ đang xem</div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <div class="text-sm text-gray-500">Sản phẩm đã bán</div>
        <div class="text-2xl font-bold text-orange-600 mt-1">{{ number_format($totalProductsSold) }}</div>
        <div class="text-xs text-gray-400 mt-1">Tổng số lượng (hoàn thành + đã thanh toán)</div>
    </div>
</div>

{{-- ===== 4 BIỂU ĐỒ - chia đều 2x2 ===== --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-5">
        <h3 class="font-semibold mb-3">Doanh thu trong kỳ</h3>
        <div style="height: 280px">
            <canvas id="revenueChart" data-labels='@json($revenueLabels)' data-values='@json($revenueData)'
                data-profit='@json($profitData)'></canvas>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <h3 class="font-semibold mb-3">Đơn theo trạng thái</h3>
        <div style="height: 280px">
            <canvas id="statusChart" data-labels='@json($statusLabels)' data-values='@json($statusData)'></canvas>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <h3 class="font-semibold mb-3">Top 5 sản phẩm bán chạy</h3>
        <div style="height: 260px">
            <canvas id="topProductsChart" data-labels='@json($topProductsLabels)'
                data-values='@json($topProductsData)'></canvas>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-5">
        <h3 class="font-semibold mb-3">Người dùng mới trong kỳ</h3>
        <div style="height: 260px">
            <canvas id="newUsersChart" data-labels='@json($userLabels)' data-values='@json($userData)'></canvas>
        </div>
    </div>
</div>

{{-- ===== LOW STOCK ===== --}}
<div class="bg-white rounded-xl shadow-sm p-5">
    <h3 class="font-semibold mb-3">⚠ Sản phẩm sắp hết hàng</h3>
    @if ($lowStocks->isEmpty())
    <p class="text-sm text-gray-500">Không có sản phẩm nào sắp hết hàng.</p>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-3 py-2">Sản phẩm</th>
                    <th class="px-3 py-2">Phân loại</th>
                    <th class="px-3 py-2">Kho</th>
                    <th class="px-3 py-2 text-right">Tồn</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($lowStocks as $inv)
                <tr>
                    <td class="px-3 py-2">{{ $inv->variant?->product?->name ?? '(đã xoá)' }}</td>
                    <td class="px-3 py-2 text-gray-600">{{ $inv->variant?->display_name }}</td>
                    <td class="px-3 py-2 text-gray-600">{{ $inv->warehouse?->name }}</td>
                    <td class="px-3 py-2 text-right font-semibold text-red-600">{{ $inv->quantity }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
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
                            borderColor: 'rgb(59,130,246)',
                            backgroundColor: 'rgba(59,130,246,0.1)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Lợi nhuận (₫)',
                            data: rev.profit,
                            borderColor: 'rgb(16,185,129)',
                            backgroundColor: 'rgba(16,185,129,0.1)',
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
                        backgroundColor: ['#fbbf24', '#3b82f6', '#8b5cf6', '#10b981', '#ef4444']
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
                        backgroundColor: 'rgb(16,185,129)'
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

        const nu = readData('newUsersChart');
        if (nu) {
            new Chart(nu.el, {
                type: 'line',
                data: {
                    labels: nu.labels,
                    datasets: [{
                        label: 'Người dùng mới',
                        data: nu.values,
                        borderColor: 'rgb(168,85,247)',
                        backgroundColor: 'rgba(168,85,247,0.1)',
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