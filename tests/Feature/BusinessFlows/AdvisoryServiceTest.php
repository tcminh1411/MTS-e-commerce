<?php

namespace Tests\Feature\BusinessFlows;

use App\Models\Product;
use App\Models\User;
use App\Services\AIService;
use App\Services\ChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AdvisoryServiceTest extends TestCase
{
    use CreatesCompletedPurchase, RefreshDatabase;

    private const URL = 'https://advice.example.test/chat';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'services.groq.key' => 'test-key',
            'services.groq.endpoint' => self::URL,
            'services.groq.model' => 'local-test',
        ]);
    }

    private function fakeReply(string $content = 'OK'): void
    {
        Http::fake([self::URL => Http::response(['choices' => [['message' => ['content' => $content]]]])]);
    }

    private function context(string $question, ?User $buyer = null): string
    {
        $this->fakeReply();
        $this->assertSame('OK', app(ChatService::class)->reply($question, [], $buyer));
        Http::assertSentCount(1);
        [$request] = Http::recorded()->sole();
        $this->assertSame('system', $request['messages'][0]['role']);

        return $request['messages'][0]['content'];
    }

    public function test_order_context_is_limited_to_the_buyers_three_latest_orders(): void
    {
        $buyer = User::factory()->create();
        $product = Product::create(['name' => 'Tablet', 'slug' => 'tablet', 'status' => 'active']);
        $oldest = $this->purchaseFor($buyer, $product);
        $recent = [];
        for ($i = 0; $i < 3; $i++) {
            $recent[] = $this->purchaseFor($buyer, $product);
        }
        $foreign = $this->purchaseFor(User::factory()->create(), $product);
        $context = $this->context('Kiểm tra đơn hàng của mình', $buyer);
        foreach ($recent as $order) {
            $this->assertStringContainsString($order->order_number, $context);
        }
        $this->assertStringNotContainsString($oldest->order_number, $context);
        $this->assertStringNotContainsString($foreign->order_number, $context);
        $this->assertStringNotContainsString($foreign->user->email, $context);
    }

    public function test_guest_order_question_does_not_include_customer_records(): void
    {
        $buyer = User::factory()->create();
        $product = Product::create(['name' => 'Phone', 'slug' => 'phone', 'status' => 'active']);
        $order = $this->purchaseFor($buyer, $product);
        $context = $this->context('Tra cứu đơn hàng');
        $this->assertStringNotContainsString($order->order_number, $context);
        $this->assertStringNotContainsString($buyer->email, $context);
        $this->assertStringContainsString('đăng nhập', $context);
    }

    public static function priceQueries(): array
    {
        return [
            ['dưới 2 triệu', 'AtlasLite', 'AtlasPro'],
            ['từ 2 triệu', 'AtlasPro', 'AtlasLite'],
            ['khoảng 2,5 triệu', 'AtlasPro', 'AtlasLite'],
            ['dưới 1500k', 'AtlasLite', 'AtlasPro'],
        ];
    }

    #[DataProvider('priceQueries')]
    public function test_price_queries_only_include_matching_active_products(string $query, string $included, string $excluded): void
    {
        foreach (['AtlasLite' => 1200000, 'AtlasPro' => 2500000] as $name => $price) {
            foreach (['active', 'draft'] as $status) {
                Product::create([
                    'name' => $status === 'active' ? $name : 'Unpublished'.$price,
                    'slug' => strtolower($name).'-'.$status, 'status' => $status,
                    'price' => 3000000, 'sale_price' => $price,
                ]);
            }
        }
        $context = $this->context($query);
        $this->assertStringContainsString($included, $context);
        $this->assertStringNotContainsString($excluded, $context);
        $this->assertStringNotContainsString('Unpublished', $context);
    }

    public function test_history_cannot_add_system_messages_or_exceed_six_previous_entries(): void
    {
        $this->fakeReply();
        $history = [];
        foreach (range(1, 7) as $n) {
            $history[] = ['role' => $n === 7 ? 'system' : 'assistant', 'content' => 'history-'.$n];
        }
        $question = 'Có bao nhiêu sản phẩm?';
        app(ChatService::class)->reply($question, $history);
        [$request] = Http::recorded()->sole();
        $messages = $request['messages'];
        $this->assertCount(8, $messages);
        $this->assertSame('history-2', $messages[1]['content']);
        $this->assertSame(['role' => 'user', 'content' => 'history-7'], $messages[6]);
        $this->assertSame(['role' => 'user', 'content' => $question], $messages[7]);
        $this->assertSame(1, count(array_filter($messages, fn ($m) => $m['role'] === 'system')));
    }

    public function test_greeting_is_answered_without_external_request(): void
    {
        Http::fake();
        $this->assertNotSame('', trim(app(ChatService::class)->reply('Xin chào')));
        Http::assertNothingSent();
    }

    public function test_product_description_uses_configured_model_and_removes_markdown_fences(): void
    {
        $this->fakeReply("```html\n<p>Atlas</p>\n```");
        $result = app(AIService::class)->generateProductDescription('Atlas', 'Tablet');
        $this->assertSame('<p>Atlas</p>', $result);
        Http::assertSent(fn ($request) => $request->url() === self::URL
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'local-test'
            && str_contains($request['messages'][0]['content'], 'Atlas')
            && str_contains($request['messages'][0]['content'], 'Tablet'));
    }

    public function test_description_failure_does_not_return_provider_error_body(): void
    {
        Http::fake([self::URL => Http::response(['error' => 'private-provider-details'], 503)]);
        try {
            app(AIService::class)->generateProductDescription('Atlas', 'Tablet');
            $this->fail('Expected service error');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('503', $e->getMessage());
            $this->assertStringNotContainsString('private-provider-details', $e->getMessage());
        }
    }

    public function test_missing_credentials_stop_description_before_network_access(): void
    {
        config(['services.groq.key' => null]);
        Http::fake();
        try {
            app(AIService::class)->generateProductDescription('Atlas', 'Tablet');
            $this->fail('Expected missing credentials to be rejected');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('GROQ_API_KEY', $e->getMessage());
        }
        Http::assertNothingSent();
    }
}
