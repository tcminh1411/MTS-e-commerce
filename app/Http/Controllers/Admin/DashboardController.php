<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportReceiptDetail;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->input('period', 'this_month');
        $today = Carbon::today();

        if ($period === 'last_month') {
            $startDate = $today->copy()->subMonthNoOverflow()->startOfMonth();
            $endDate = $today->copy()->subMonthNoOverflow()->endOfMonth();
        } elseif ($period === 'this_year') {
            $startDate = $today->copy()->startOfYear();
            $endDate = $today->copy()->endOfYear();
        } elseif ($period === 'custom' && $request->filled(['from', 'to'])) {
            $startDate = Carbon::parse($request->input('from'))->startOfDay();
            $endDate = Carbon::parse($request->input('to'))->endOfDay();
        } else {
            $period = 'this_month';
            $startDate = $today->copy()->startOfMonth();
            $endDate = $today->copy()->endOfMonth();
        }

        // Nếu chọn ngược ngày thì tự đổi lại
        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        // Chỉ tính doanh thu từ đơn đã hoàn tất và đã thanh toán.
        $paidValues = ['paid', 'completed', 'partially_refunded'];
        $net = 'orders.total - COALESCE((SELECT SUM(r.amount) FROM order_refunds r WHERE r.order_id = orders.id), 0)';

        $totalRevenue = 0;
        $totalCogs = 0;
        $totalProfit = 0;
        $totalOrders = 0;
        $totalUsers = 0;
        $totalProductsSold = 0;
        $revenueLabels = [];
        $revenueData = [];
        $profitData = [];
        $statusLabels = [];
        $statusData = [];
        $topProductsLabels = [];
        $topProductsData = [];
        $userLabels = [];
        $userData = [];
        $lowStocks = collect();

        $totalRevenue = (int) Order::where('status', 'completed')
            ->whereIn('payment_status', $paidValues)
            ->whereBetween('placed_at', [$startDate, $endDate])
            ->sum(DB::raw($net));

        $totalOrders = Order::where('status', 'completed')
            ->whereIn('payment_status', $paidValues)
            ->whereBetween('placed_at', [$startDate, $endDate])
            ->count();

        // Tính giá vốn bình quân gia quyền theo sản phẩm, gộp các biến thể từ phiếu nhập đã hoàn tất.
        $costMapByProduct = ImportReceiptDetail::whereHas('receipt', fn ($q) => $q->where('status', 'completed'))
            ->join('product_variants', 'product_variants.id', '=', 'import_receipt_details.product_variant_id')
            ->selectRaw('product_variants.product_id, SUM(import_receipt_details.quantity * import_receipt_details.unit_cost) / NULLIF(SUM(import_receipt_details.quantity), 0) as avg_cost')
            ->groupBy('product_variants.product_id')
            ->pluck('avg_cost', 'product_variants.product_id');

        $orderItems = OrderItem::whereHas('order', fn ($q) => $q->where('status', 'completed')
            ->whereIn('payment_status', $paidValues)
            ->whereBetween('placed_at', [$startDate, $endDate]))
            ->selectRaw('product_id, SUM(quantity) as total_qty')
            ->groupBy('product_id')
            ->get();

        foreach ($orderItems as $it) {
            $totalCogs += $it->total_qty * (float) ($costMapByProduct[$it->product_id] ?? 0);
            $totalProductsSold += $it->total_qty;
        }
        $totalProfit = $totalRevenue - (int) $totalCogs;
        $totalCogs = (int) $totalCogs;

        $totalUsers = User::whereBetween('created_at', [$startDate, $endDate])->count();

        $days = $startDate->copy()->diffInDays($endDate) + 1;
        // Nếu chọn Năm nay thì gộp theo tháng, không vẽ 365 điểm
        $groupByMonth = $days > 62;

        if ($groupByMonth) {
            $month = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', placed_at)" : "DATE_FORMAT(placed_at, '%Y-%m')";
            $revenueRaw = Order::where('status', 'completed')->whereIn('payment_status', $paidValues)
                ->whereBetween('placed_at', [$startDate, $endDate])
                ->selectRaw($month.' as d, SUM('.$net.') as total')
                ->groupBy('d')->pluck('total', 'd');
            $avgCogsRatio = $totalRevenue > 0 ? $totalCogs / $totalRevenue : 0;
            for ($i = 0; $i < 12; $i++) {
                $date = $startDate->copy()->addMonths($i);
                $key = $date->format('Y-m');
                $rev = (int) ($revenueRaw[$key] ?? 0);
                $revenueLabels[] = $date->format('m/Y');
                $revenueData[] = $rev;
                $profitData[] = (int) round($rev * (1 - $avgCogsRatio));
            }
        } else {
            $revenueRaw = Order::where('status', 'completed')->whereIn('payment_status', $paidValues)
                ->whereBetween('placed_at', [$startDate, $endDate])
                ->selectRaw('DATE(placed_at) as d, SUM('.$net.') as total')
                ->groupBy('d')->pluck('total', 'd');
            $avgCogsRatio = $totalRevenue > 0 ? $totalCogs / $totalRevenue : 0;
            for ($i = 0; $i < $days; $i++) {
                $date = $startDate->copy()->addDays($i);
                $key = $date->toDateString();
                $rev = (int) ($revenueRaw[$key] ?? 0);
                $revenueLabels[] = $date->format('d/m');
                $revenueData[] = $rev;
                $profitData[] = (int) round($rev * (1 - $avgCogsRatio));
            }
        }

        $statusRaw = Order::whereBetween('placed_at', [$startDate, $endDate])
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $statusMap = ['pending' => 'Chờ xử lý', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'];
        foreach ($statusMap as $k => $label) {
            $statusLabels[] = $label;
            $statusData[] = (int) ($statusRaw[$k] ?? 0);
        }

        $topProducts = OrderItem::selectRaw('product_name, SUM(quantity) as total_qty')
            ->whereHas('order', fn ($q) => $q->where('status', 'completed')->whereIn('payment_status', $paidValues)->whereBetween('placed_at', [$startDate, $endDate]))
            ->groupBy('product_name')->orderByDesc('total_qty')->limit(5)->get();
        $topProductsLabels = $topProducts->pluck('product_name')->all();
        $topProductsData = $topProducts->pluck('total_qty')->map(fn ($v) => (int) $v)->all();

        if ($groupByMonth) {
            $month = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', created_at)" : "DATE_FORMAT(created_at, '%Y-%m')";
            $userRaw = User::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw($month.' as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
            for ($i = 0; $i < 12; $i++) {
                $date = $startDate->copy()->addMonths($i);
                $userLabels[] = $date->format('m/Y');
                $userData[] = (int) ($userRaw[$date->format('Y-m')] ?? 0);
            }
        } else {
            $userRaw = User::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');
            for ($i = 0; $i < $days; $i++) {
                $date = $startDate->copy()->addDays($i);
                $userLabels[] = $date->format('d/m');
                $userData[] = (int) ($userRaw[$date->toDateString()] ?? 0);
            }
        }

        $lowStocks = Inventory::whereColumn('quantity', '<=', 'low_stock_threshold')
            ->whereHas('variant.product')->with(['variant.product', 'warehouse'])
            ->orderBy('quantity')->orderBy('id')->limit(10)->get();

        // Keep the same ten lowest stock entries when sorting their display.
        if (in_array($request->query('sort'), ['0', 0], true)) {
            $lowStocks = $lowStocks->sortBy(
                fn ($item) => $item->variant?->product?->name ?? '',
                SORT_NATURAL | SORT_FLAG_CASE,
                $request->query('direction') !== 'asc'
            )->values();
        }

        return view('admin.dashboard', compact(
            'period',
            'startDate',
            'endDate',
            'totalRevenue',
            'totalCogs',
            'totalProfit',
            'totalOrders',
            'totalUsers',
            'totalProductsSold',
            'revenueLabels',
            'revenueData',
            'profitData',
            'statusLabels',
            'statusData',
            'topProductsLabels',
            'topProductsData',
            'userLabels',
            'userData',
            'lowStocks'
        ));
    }
}
