<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('inventory:check')]
#[Description('Đối soát tồn kho và biến động, chỉ đọc dữ liệu')]
class CheckInventory extends Command
{
    public function handle(): int
    {
        $issues = 0;
        $balances = DB::table('inventories')->selectRaw('product_variant_id, SUM(quantity) AS on_hand, MIN(quantity) AS lowest')
            ->groupBy('product_variant_id');
        $variants = DB::table('product_variants as v')
            ->leftJoinSub($balances, 'b', 'b.product_variant_id', '=', 'v.id')
            ->selectRaw('v.id, v.sku, v.stock, COALESCE(b.on_hand,0) AS on_hand, b.lowest')
            ->whereRaw('v.stock <> COALESCE(b.on_hand,0) OR v.stock < 0 OR b.lowest < 0')
            ->orderBy('v.id');
        foreach ($variants->cursor() as $row) {
            $diff = $row->stock - $row->on_hand;
            $reason = $row->lowest < 0 || $row->stock < 0 ? 'Tồn âm' : 'Lệch tồn';
            $this->warn("{$reason} #{$row->id} SKU {$row->sku}: stock={$row->stock}, tổng kho={$row->on_hand}, chênh lệch={$diff}");
            $issues++;
        }

        // Opening balances need no movement. Only validate facts recorded on each row.
        $movements = DB::table('stock_movements as m')->join('product_variants as v', 'v.id', '=', 'm.product_variant_id')
            ->select('m.*', 'v.sku')
            ->whereRaw("stock_before + quantity <> stock_after OR stock_before < 0 OR stock_after < 0
                OR (type = 'out' AND quantity >= 0) OR (type IN ('in','return') AND quantity <= 0)")
            ->orderBy('m.id');
        foreach ($movements->cursor() as $row) {
            $this->warn("Biến động #{$row->id}, kho #{$row->warehouse_id}, biến thể #{$row->product_variant_id} SKU {$row->sku}: {$row->stock_before} + ({$row->quantity}) → {$row->stock_after}");
            $issues++;
        }

        $excess = DB::table('stock_movements as m')
            ->leftJoin('return_requests as r', function ($join) {
                $join->on('m.reference_id', '=', 'r.id')->where('m.reference_type', 'return');
            })
            ->join('product_variants as v', 'v.id', '=', 'm.product_variant_id')
            ->where(fn ($q) => $q->where('m.reference_type', 'order')->orWhereNotNull('r.id'))
            ->whereIn('m.type', ['out', 'return'])
            ->selectRaw('COALESCE(r.order_id,m.reference_id) AS order_id, m.warehouse_id, m.product_variant_id, v.sku, SUM(m.quantity) AS excess')
            ->groupByRaw('COALESCE(r.order_id,m.reference_id), m.warehouse_id, m.product_variant_id, v.sku')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('stock_movements as shipment')
                ->where('shipment.reference_type', 'order')->where('shipment.type', 'out')
                ->whereColumn('shipment.product_variant_id', 'm.product_variant_id')
                ->whereRaw('shipment.reference_id = COALESCE(r.order_id,m.reference_id)'))
            ->havingRaw('SUM(m.quantity)>0')->orderBy('m.warehouse_id');
        foreach ($excess->cursor() as $row) {
            $this->warn("Hoàn vượt {$row->excess} cho đơn #{$row->order_id}, kho #{$row->warehouse_id}, biến thể #{$row->product_variant_id} SKU {$row->sku}");
            $issues++;
        }

        $this->line("Đối soát xong. Phát hiện {$issues} bất thường. Không thay đổi dữ liệu.");

        return $issues ? self::FAILURE : self::SUCCESS;
    }
}
