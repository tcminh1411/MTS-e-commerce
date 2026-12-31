<?php

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class ChatbotControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_validates_message_and_history_limit(): void
    {
        $this->postJson(route('chatbot.reply'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message']);

        $history = [];
        for ($index = 0; $index < 11; $index++) {
            $history[] = ['role' => 'user', 'content' => 'Tin nhắn '.$index];
        }

        $this->postJson(route('chatbot.reply'), [
            'message' => 'Xin chào',
            'history' => $history,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['history']);
    }

    public function test_chat_service_catalog_uses_variant_stock_and_accepts_configured_model(): void
    {
        config([
            'services.groq.key' => 'test-key',
            'services.groq.endpoint' => 'https://example.test/chat/completions',
            'services.groq.model' => 'test-model',
        ]);

        $product = Product::create([
            'name' => 'Test product',
            'slug' => 'test-product',
            'price' => 100000,
            'status' => 'active',
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'TEST-STOCK',
            'name' => 'Default',
            'is_default' => true,
            'stock' => 7,
            'status' => 'active',
        ]);

        Http::fake([
            'https://example.test/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => 'Đã tư vấn']],
                ],
            ]),
        ]);

        $reply = app(ChatService::class)->reply('Có sản phẩm nào không?');

        $this->assertSame('Đã tư vấn', $reply);
        Http::assertSent(function ($request): bool {
            $data = $request->data();
            $prompt = collect($data['messages'] ?? [])
                ->pluck('content')
                ->implode("\n");

            return $request->url() === 'https://example.test/chat/completions'
                && $data['model'] === 'test-model'
                && str_contains($prompt, 'Test product')
                && str_contains($prompt, 'Tồn: 7');
        });
    }

    public function test_chatbot_returns_service_reply(): void
    {
        $this->mock(ChatService::class)
            ->shouldReceive('reply')
            ->once()
            ->with('Cần tư vấn sản phẩm', [], null)
            ->andReturn('Mình có thể giúp gì?');

        $this->postJson(route('chatbot.reply'), ['message' => 'Cần tư vấn sản phẩm'])
            ->assertOk()
            ->assertJsonPath('reply', 'Mình có thể giúp gì?');
    }

    public function test_chatbot_passes_the_authenticated_user_to_the_service(): void
    {
        $user = User::factory()->create();
        $this->mock(ChatService::class)->shouldReceive('reply')->once()
            ->with('Xin chào', [], $user)->andReturn('OK');
        $this->actingAs($user)->postJson(route('chatbot.reply'), ['message' => 'Xin chào'])
            ->assertOk()->assertJsonPath('reply', 'OK');
    }

    public function test_chatbot_logs_failure_and_returns_generic_error(): void
    {
        $exception = new RuntimeException('Secret upstream response');

        $this->mock(ChatService::class)
            ->shouldReceive('reply')
            ->once()
            ->andThrow($exception);

        Log::shouldReceive('error')
            ->once()
            ->with('Chatbot reply failed', \Mockery::on(
                fn (array $context): bool => $context === ['exception_type' => $exception::class]
            ));

        $this->postJson(route('chatbot.reply'), ['message' => 'Xin chào'])
            ->assertInternalServerError()
            ->assertJson([
                'ok' => false,
                'message' => 'Có lỗi xảy ra, vui lòng thử lại.',
            ])
            ->assertJsonMissing(['message' => 'Secret upstream response']);
    }

    public function test_chatbot_limits_requests_to_ten_per_minute(): void
    {
        $this->mock(ChatService::class)
            ->shouldReceive('reply')
            ->times(10)
            ->andReturn('OK');

        for ($request = 0; $request < 10; $request++) {
            $this->postJson(route('chatbot.reply'), ['message' => 'Xin chào'])
                ->assertOk();
        }

        $this->postJson(route('chatbot.reply'), ['message' => 'Xin chào'])
            ->assertTooManyRequests();
    }
}
