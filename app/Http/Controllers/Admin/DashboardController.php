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
            [$startDate, $endDate] = [$endDate->startOfDay(), $startDate->endOfDay()];
        }

        // Revenue and COGS are grouped from completed, collected orders.
        $paidValues = ['paid', 'completed', 'partially_refunded'];
        $net = 'orders.total - COALESCE((SELECT SUM(r.amount) FROM order_refunds r WHERE r.order_id = orders.id), 0)';

        $totalCogs = 0;
        $totalProductsSold = 0;
        $revenueLabels = [];
        $revenueData = [];
        $profitData = [];
        $statusLabels = [];
        $statusData = [];
        $userData = [];

        // Tính giá vốn bình quân gia quyền theo sản phẩm, gộp các biến thể từ phiếu nhập đã hoàn tất.
        $costMapByProduct = ImportReceiptDetail::whereHas('receipt', fn ($q) => $q->where('status', 'completed'))
            ->join('product_variants', 'product_variants.id', '=', 'import_receipt_details.product_variant_id')
            ->selectRaw('product_variants.product_id, SUM(import_receipt_details.quantity * import_receipt_details.unit_cost) / NULLIF(SUM(import_receipt_details.quantity), 0) as avg_cost')
            ->groupBy('product_variants.product_id')
            ->pluck('avg_cost', 'product_variants.product_id');

        $days = (int) $startDate->diffInDays($endDate->copy()->startOfDay()) + 1;
        $groupByMonth = $days > 62;
        $periodSql = $groupByMonth
            ? (DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', placed_at)" : "DATE_FORMAT(placed_at, '%Y-%m')")
            : 'DATE(placed_at)';
        $sales = Order::where('status', 'completed')->whereIn('payment_status', $paidValues)
            ->whereBetween('placed_at', [$startDate, $endDate]);
        $revenueRaw = (clone $sales)->selectRaw($periodSql.' as d, SUM('.$net.') as total, COUNT(*) as orders_count')
            ->groupBy('d')->get()->keyBy('d');
        $totalRevenue = (int) $revenueRaw->sum('total');
        $totalOrders = (int) $revenueRaw->sum('orders_count');

        // Keep sales at order level. Only legacy lines without a shipping snapshot use average cost.
        $orderItems = OrderItem::joinSub($sales->selectRaw('id, '.$periodSql.' as period_key'), 'sales', 'sales.id', '=', 'order_items.order_id')
            ->selectRaw('period_key, product_id, unit_cost, SUM(quantity) as total_qty')
            ->groupBy('period_key', 'product_id', 'unit_cost')->get();
        $costs = [];
        foreach ($orderItems as $it) {
            $cost = $it->unit_cost ?? $costMapByProduct[$it->product_id] ?? 0;
            $costs[$it->period_key] = ($costs[$it->period_key] ?? 0) + $it->total_qty * (float) $cost;
            $totalProductsSold += $it->total_qty;
        }
        $totalUsers = User::whereBetween('created_at', [$startDate, $endDate])->count();
        $userRaw = User::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw(str_replace('placed_at', 'created_at', $periodSql).' as d, COUNT(*) as c')
            ->groupBy('d')->pluck('c', 'd');
        $date = $groupByMonth ? $startDate->copy()->startOfMonth() : $startDate->copy();
        while ($date->lte($endDate)) {
            $key = $date->format($groupByMonth ? 'Y-m' : 'Y-m-d');
            $rev = (int) ($revenueRaw[$key]->total ?? 0);
            $cost = (int) ($costs[$key] ?? 0);
            $totalCogs += $cost;
            $revenueLabels[] = $date->format($groupByMonth ? 'm/Y' : 'd/m');
            $revenueData[] = $rev;
            $profitData[] = $rev - $cost;
            $userData[] = (int) ($userRaw[$key] ?? 0);
            $groupByMonth ? $date->addMonth() : $date->addDay();
        }
        $userLabels = $revenueLabels;
        $totalProfit = $totalRevenue - $totalCogs;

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
