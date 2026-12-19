<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AIService
{
    public function generateProductDescription(string $productName, string $categoryName): string
    {
        $apiKey = config('services.groq.key');
        if (! $apiKey) {
            throw new RuntimeException('Chưa cấu hình GROQ_API_KEY.');
        }

        $prompt = "Viết đoạn mô tả sản phẩm chuẩn SEO bằng tiếng Việt cho: {$productName} (Danh mục: {$categoryName}). "
            . "Yêu cầu: "
            . "- KHÔNG ĐƯỢC BỊA thông số kỹ thuật (công suất, dung lượng, chuẩn chống nước, thời gian pin...). "
            . "- Nếu không có thông số cụ thể, chỉ mô tả chung về công dụng và trải nghiệm. "
            . "- 1 đoạn <p> mở đầu + danh sách <ul><li> 3,4 đặc điểm. "
            . "- Chỉ trả về HTML, không markdown. Kết thúc bằng </li></ul>.";

        $response = Http::timeout(30)->withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
        ])->post((string) config('services.groq.endpoint'), [
            'model' => (string) config('services.groq.model'),
            'messages' => [['role' => 'user', 'content' => $prompt]],
            'max_tokens' => 600,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Lỗi AI: ' . $response->status());
        }

        $text = $response->json()['choices'][0]['message']['content'] ?? '';

        return trim(str_replace(['```html', '```'], '', $text));
    }
}
