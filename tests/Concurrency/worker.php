<?php

use App\Http\Controllers\Admin\OrderController;
use App\Mail\StockAvailableMail;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\CheckoutQuote;
use App\Services\CheckoutSubmission;
use App\Services\InventoryService;
use App\Services\OrderRefundService;
use App\Services\OrderService;
use App\Services\VNPayPayments;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/verify.php';

[, $action, $payload] = $argv;
$p = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
Auth::setUser(User::findOrFail($p['actor']));
$inventory = app(InventoryService::class);
$orders = app(OrderService::class);
$payments = app(VNPayPayments::class);
$order = isset($p['order']) ? Order::findOrFail($p['order']) : null;

// Force both transactions to take their snapshot before either can commit.
$snapshot = in_array($action, ['release', 'deduct', 'refund', 'personalCoupon', 'restore', 'returned'], true);
if ($snapshot) {
    DB::beginTransaction();
    DB::table('orders')->count();
}

function barrier(): void
{
    echo "READY\n";
    if (trim((string) fgets(STDIN)) !== 'GO') {
        exit(2);
    }
}
if ($action === 'alert') {
    Mail::fake();
    DB::listen(function ($query) {
        if (str_contains($query->sql, 'from `stock_alerts`')) {
            barrier();
        }
    });
} else {
    barrier();
}
try {
    switch ($action) {
        case 'buy':
        case 'personalCoupon':
            $orders->placeOrder($p['data'], $p['item']);
            break;
        case 'cart':
            $orders->placeOrder($p['data']);
            break;
        case 'intent':
            session()->setId($p['session']);
            $item = CartItem::fromBuyNow($p['item']);
            $item->unit_price = $item->variant->final_price;
            $quote = CheckoutQuote::capture(collect([$item]), ShippingZone::with('rates')->get(), 100000, 0, $p['item'], $p['intent']);
            app(CheckoutSubmission::class)->submit($p['id'], $quote, $p['data']);
            break;
        case 'adjust':
            $inventory->adjustBatch($p['warehouse'], [['id' => $p['item']['variant_id'], 'quantity' => 1]], 'out', 'Test', (string) Str::uuid());
            break;
        case 'alert':
            $inventory->notifyStockAlerts($p['item']['variant_id']);
            if (Mail::sent(StockAvailableMail::class)->isEmpty()) {
                echo "REJECTED\n";
                exit;
            }
            break;
        case 'restore':
            $inventory->restore($order, true);
            break;
        case 'returned':
            app(OrderRefundService::class)->record($order, 70000, 'return-'.$order->returnRequest->id, 'Return', $order->returnRequest, true);
            break;
        case 'refund':
            app(OrderRefundService::class)->record($order, 70000, (string) Str::uuid(), 'Test');
            break;
        case 'release':
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $locked->update(['status' => 'cancelled']);
            $inventory->releaseReservation($locked);
            break;
        case 'deduct':
            $inventory->deduct($order, $p['warehouse']);
            $order->update(['status' => 'shipping']);
            break;
        case 'shipping':
        case 'cancelled':
            $req = Request::create('/', 'PATCH', ['to_status' => $action, 'warehouse_id' => $p['warehouse'], 'cancellation_reason' => 'Khách yêu cầu hủy']);
            $req->setUserResolver(fn () => auth()->user());
            app(OrderController::class)->updateStatus($req, $order, $inventory, $orders);
            break;
        case 'expire':
            Carbon::setTestNow(now()->addMinutes(16));
            $payments->expire($order->id);
            break;
        case 'ipn':
            $code = $payments->receive($order, ['vnp_TxnRef' => $order->payments()->sole()->reference, 'vnp_Amount' => (string) ($order->total * 100), 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00']);
            if ($code !== '00') {
                throw new LogicException("IPN: $code");
            }
            break;
        default:
            throw new LogicException($action);
    }
    if ($snapshot) {
        DB::commit();
    }
    echo "OK\n";
} catch (Throwable $e) {
    if ($snapshot) {
        DB::rollBack();
    }
    if ($e instanceof ValidationException || get_class($e) === RuntimeException::class || $e instanceof DomainException) {
        echo 'Rejected: '.$e->getMessage()."\n";
    } else {
        throw $e;
    }
}
