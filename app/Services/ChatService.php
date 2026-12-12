<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Xử lý nghiệp vụ tư vấn trực tuyến dùng chung. */
class ChatService
{
    public function reply(string $message, array $history = [], ?User $user = null): string
    {
        $apiKey = config('services.groq.key');
        if (! $apiKey) {
            throw new RuntimeException('Chưa cấu hình GROQ_API_KEY trong .env');
        }

        $text = mb_strtolower(trim($message));

        if ($this->isGreeting($text)) {
            return 'Chào anh/chị! Em là trợ lý AI của MTS. Anh/chị muốn tìm điện thoại, laptop hay tai nghe ạ?';
        }

        $context = $this->buildContext($text, $user);

        $system = "Bạn là nhân viên tư vấn bán hàng của MTS (shop công nghệ).\n\n"
            . "=== DỮ LIỆU ĐÃ TÌM ĐƯỢC (CHỈ DÙNG DỮ LIỆU NÀY) ===\n{$context}\n\n"
            . "=== QUY TẮC BẮT BUỘC ===\n"
            . "1. Chỉ trả lời dựa trên dữ liệu trên, KHÔNG bịa sản phẩm, giá, tồn kho, mã đơn.\n"
            . "2. Nếu dữ liệu ghi 'Không tìm thấy' thì nói không có, gợi ý sản phẩm khác nếu có.\n"
            . "3. Hỏi đơn hàng mà chưa đăng nhập -> hướng dẫn đăng nhập và vào menu 'Đơn hàng'.\n"
            . "4. Xưng 'em', gọi khách 'anh/chị'. Trả lời ngắn gọn, dùng bullet.\n"
            . "5. Ngoài lề (chính trị, tôn giáo) -> từ chối khéo, quay lại chủ đề mua sắm.\n"
            . "6. Hỏi chi tiết sản phẩm -> hướng dẫn người dùng tìm kiếm sản phẩm tại trang web.\n";

        $messages = [['role' => 'system', 'content' => $system]];

        foreach (array_slice($history, -6) as $h) {
            if (! isset($h['role'], $h['content'])) {
                continue;
            }
            $role = in_array($h['role'], ['user', 'assistant'], true) ? $h['role'] : 'user';
            $messages[] = ['role' => $role, 'content' => (string) $h['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        $response = null;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $response = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
            ])->post((string) config('services.groq.endpoint'), [
                'model' => (string) config('services.groq.model'),
                'messages' => $messages,
                'temperature' => 0.3,
                'max_tokens' => 400,
            ]);

            if ($response->status() !== 429) {
                break;
            }
            sleep(2);
        }

        if ($response->failed()) {
            Log::error('Groq Chat Error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException('Lỗi kết nối AI');
        }

        return trim($response->json()['choices'][0]['message']['content'] ?? 'Xin lỗi, em đang bận.');
    }

    private function isGreeting(string $text): bool
    {
        $greetings = ['hello', 'hi', 'chào', 'xin chào', 'alo', 'hey', 'hii'];
        foreach ($greetings as $g) {
            if ($text === $g || str_starts_with($text, $g . ' ')) {
                return true;
            }
        }

        return false;
    }


    private function parsePriceFilter(string $text): ?array
    {
        $text = mb_strtolower($text);
        if (!preg_match('/(\d+(?:[.,]\d+)?)\s*(triệu|tr|tỷ|ty|k|nghìn|ngàn|đồng|đ|vnd)?/u', $text, $m)) {
            return null;
        }
        $num = (float) str_replace(',', '.', $m[1]);
        $unit = $m[2] ?? '';
        // Không có đơn vị tiền (ví dụ 18 trong iPhone 18, 256 trong 256GB) thì không phải giá
        if ($unit === '') {
            return null;
        }
        $price = match ($unit) {
            'tỷ', 'ty' => $num * 1_000_000_000,
            'triệu', 'tr' => $num * 1_000_000,
            'k', 'nghìn', 'ngàn' => $num * 1_000,
            default => $num < 1000 ? $num * 1_000_000 : $num,
        };
        $op = '=';
        if (str_contains($text, 'trên') || str_contains($text, 'trở lên') || str_contains($text, 'trở đi') || str_contains($text, 'từ') || str_contains($text, 'hơn') || str_contains($text, '>') || str_contains($text, '>=')) {
            $op = '>';
        } elseif (str_contains($text, 'dưới') || str_contains($text, '<')) {
            $op = '<';
        } elseif (str_contains($text, 'khoảng') || str_contains($text, 'quanh') || str_contains($text, 'tầm') || str_contains($text, 'xung quanh') || str_contains($text, '~')) {
            $op = '~';
        }
        return ['op' => $op, 'price' => $price];
    }

    private function productContextByPrice(float $price, string $op): string
    {
        $q = Product::query()->where('status', 'active');
        if ($op === '>') {
            $q->where('sale_price', '>=', $price);
        } elseif ($op === '<') {
            $q->where('sale_price', '<', $price);
        } elseif ($op === '~') {
            $q->whereBetween('sale_price', [$price * 0.9, $price * 1.1]);
        } else {
            $q->whereBetween('sale_price', [$price - 500000, $price + 500000]);
        }
        $products = $q->orderBy('sale_price')->limit(10)->get();
        if ($products->isEmpty()) {
            return "Không có sản phẩm nào thỏa mãn mức giá đó trong kho.";
        }
        $lines = [];
        foreach ($products as $pr) {
            $lines[] = "- {$pr->name}: " . number_format($pr->sale_price, 0, ',', '.') . "đ";
        }
        return "Danh sách sản phẩm theo giá yêu cầu:\n" . implode("\n", $lines);
    }

    private function buildContext(string $text, ?User $user): string
    {
        $priceFilter = $this->parsePriceFilter($text);
        if ($priceFilter) {
            return $this->productContextByPrice($priceFilter['price'], $priceFilter['op']);
        }
        if ($this->contains($text, ['đơn', 'đơn hàng', 'đơn của', 'mã đơn', 'đơn mình', 'check đơn', 'tra cứu đơn'])) {
            return $this->orderContext($user);
        }

        if ($this->contains($text, ['bao nhiêu sản phẩm', 'có bao nhiêu', 'tổng bao nhiêu', 'mấy sản phẩm'])) {
            $total = Product::query()->where('status', 'active')->count();
            $saleCount = Product::query()
                ->where('status', 'active')
                ->whereNotNull('sale_price')
                ->whereColumn('sale_price', '<', 'price')
                ->count();

            return "TỔNG SẢN PHẨM ĐANG BÁN: {$total}\nSỐ SẢN PHẨM ĐANG GIẢM GIÁ: {$saleCount}";
        }

        if ($this->contains($text, ['sale', 'giảm giá', 'khuyến mãi', 'khuyến mại', 'đang giảm'])) {
            return $this->saleContext();
        }

        if ($this->contains($text, ['bán chạy', 'hot', 'top', 'best seller', 'bán nhiều'])) {
            return $this->topContext();
        }

        return $this->productContext($text);
    }

    private function saleContext(): string
    {
        $saleCount = Product::query()
            ->where('status', 'active')
            ->whereNotNull('sale_price')
            ->whereColumn('sale_price', '<', 'price')
            ->count();

        $list = Product::query()
            ->where('status', 'active')
            ->whereNotNull('sale_price')
            ->whereColumn('sale_price', '<', 'price')
            ->orderByDesc('sold_count')
            ->take(10)
            ->get()
            ->map(function ($p) {
                $percent = $p->price > 0
                    ? round((1 - $p->sale_price / $p->price) * 100)
                    : 0;

                return '- ' . $p->name
                    . ' | Gốc: ' . number_format((float) $p->price, 0, ',', '.') . 'đ'
                    . ' -> ' . number_format((float) $p->sale_price, 0, ',', '.') . 'đ'
                    . ' (-' . $percent . '%)';
            })
            ->implode("\n");

        return "SỐ SẢN PHẨM ĐANG GIẢM GIÁ: {$saleCount}\n{$list}";
    }

    private function topContext(): string
    {
        $list = Product::query()
            ->where('status', 'active')
            ->orderByDesc('sold_count')
            ->take(5)
            ->get()
            ->map(
                fn($p) => '- ' . $p->name
                    . ' | Đã bán: ' . $p->sold_count
                    . ' | Giá: ' . number_format((float) ($p->sale_price ?? $p->price), 0, ',', '.') . 'đ'
            )
            ->implode("\n");

        return "TOP 5 BÁN CHẠY:\n{$list}";
    }

    private function productContext(string $text): string
    {
        $maxPrice = $this->extractMaxPrice($text);
        $keywords = $this->extractKeywords($text);

        $products = Product::query()
            ->where('status', 'active')
            ->when($maxPrice, fn($q) => $q->where(function ($sub) use ($maxPrice) {
                $sub->where('price', '<=', $maxPrice)
                    ->orWhere('sale_price', '<=', $maxPrice);
            }))
            ->when($keywords->isNotEmpty(), function ($q) use ($keywords) {
                $q->where(function ($sub) use ($keywords) {
                    foreach ($keywords as $kw) {
                        $sub->where('name', 'like', '%' . $kw . '%');
                    }
                });
            })
            ->orderByDesc('sold_count')
            ->take(8)
            ->with(['variants' => fn($q) => $q->where('status', 'active')])
            ->get();

        if ($products->isEmpty()) {
            return 'Không tìm thấy sản phẩm phù hợp với yêu cầu.';
        }

        return $products->map(function ($p) {
            $variantText = $p->variants->map(
                fn($v) => '    + Phân loại [' . $v->name . '] - Giá: '
                    . number_format((float) ($v->sale_price ?? $v->price), 0, ',', '.')
                    . 'đ - Tồn: ' . $v->stock
            )->implode("\n");

            return '- SP: ' . $p->name
                . ' | Giá: ' . number_format((float) ($p->sale_price ?? $p->price), 0, ',', '.') . 'đ'
                . ' | Tồn tổng: ' . $p->variants->sum('stock') . "\n"
                . ($variantText ?: '    + (Không có phân loại phụ)');
        })->implode("\n\n");
    }

    private function orderContext(?User $user): string
    {
        if (! $user) {
            return 'Khách chưa đăng nhập tài khoản. Hướng dẫn khách đăng nhập và vào menu Đơn hàng.';
        }

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->with('items')
            ->latest('id')
            ->take(3)
            ->get();

        if ($orders->isEmpty()) {
            return 'Tài khoản khách hàng: ' . $user->full_name . ' (' . $user->email . ")\nKhách chưa có đơn hàng nào.";
        }

        $statusLabels = [
            'pending' => 'Chờ xử lý',
            'confirmed' => 'Đã xác nhận',
            'shipping' => 'Đang giao hàng',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];

        $list = $orders->map(function ($o) use ($statusLabels) {
            $status = $statusLabels[$o->status] ?? $o->status;
            $payment = $o->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán';
            $items = $o->items->map(
                fn($i) => $i->product_name . ' (' . $i->variant_name . ') x' . $i->quantity
            )->implode(', ');
            $date = $o->placed_at
                ? $o->placed_at->format('d/m/Y H:i')
                : $o->created_at->format('d/m/Y H:i');

            return '- Mã đơn #' . $o->order_number
                . ' | Trạng thái: [' . $status . ']'
                . ' | Thanh toán: ' . $payment
                . ' | Tổng tiền: ' . number_format((float) $o->total, 0, ',', '.') . 'đ'
                . ' | Ngày đặt: ' . $date . "\n"
                . '  Sản phẩm: ' . $items;
        })->implode("\n");

        return 'Tài khoản khách hàng: ' . $user->full_name . ' (' . $user->email . ")\n"
            . "DANH SÁCH 3 ĐƠN GẦN NHẤT:\n{$list}";
    }

    private function extractMaxPrice(string $text): ?float
    {
        if (! preg_match('/(dưới|dưới|tầm|khoảng|tối đa|max)\s*([\d.,]+)\s*(tỷ|ty|triệu|tr|k|nghìn|đ)?/u', $text, $m)) {
            return null;
        }

        $number = (float) str_replace(',', '.', $m[2]);
        $unit = $m[3] ?? '';

        return match ($unit) {
            'tỷ', 'ty' => $number * 1000000000,
            'triệu', 'tr' => $number * 1000000,
            'k', 'nghìn' => $number * 1000,
            default => $number,
        };
    }

    private function extractKeywords(string $text): \Illuminate\Support\Collection
    {
        $stopwords = [
            'cho',
            'em',
            'anh',
            'chị',
            'tìm',
            'gợi',
            'ý',
            'gợi ý',
            'dưới',
            'trên',
            'tầm',
            'khoảng',
            'triệu',
            'nghìn',
            'sản',
            'phẩm',
            'nào',
            'có',
            'không',
            'giá',
            'bao',
            'nhiêu',
            'mua',
            'tư',
            'vấn',
            'shop',
            'mình',
            'muốn',
            'cần',
            'xem',
            'cho',
            'xin',
            'với',
            'của',
        ];

        $words = preg_split('/[^\p{L}\p{N}]+/u', $text) ?: [];

        return collect($words)
            ->map(fn($w) => mb_strtolower(trim($w)))
            ->filter(fn($w) => mb_strlen($w) >= 2 && ! in_array($w, $stopwords, true) && ! is_numeric($w))
            ->unique()
            ->values();
    }

    private function contains(string $text, array $needles): bool
    {
        foreach ($needles as $n) {
            if (str_contains($text, $n)) {
                return true;
            }
        }

        return false;
    }
}
