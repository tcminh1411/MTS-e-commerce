<?php

namespace Tests\Feature\Content;

use App\Models\Faq;
use PHPUnit\Framework\Attributes\DataProvider;

class FaqPublishingTest extends ContentTestCase
{
    private function data(string $question = 'Khi nào nhận hàng?'): array
    {
        return [
            'question' => $question, 'answer' => 'Tra cứu trong đơn hàng.',
            'category' => 'shipping', 'sort_order' => 8, 'is_active' => true,
        ];
    }

    public function test_admin_can_publish_edit_unpublish_and_delete_a_question(): void
    {
        $this->signInAs();
        $index = route('admin.faqs.index');
        $this->post(route('admin.faqs.store'), $this->data())->assertRedirect($index)->assertSessionHasNoErrors();
        $faq = Faq::sole();
        $this->assertTrue($faq->is_active);
        $this->get(route('admin.faqs.create'))->assertOk()
            ->assertViewHas('faq', fn ($row) => $row->sort_order === 9 && $row->is_active);
        $this->get(route('admin.faqs.edit', $faq))->assertOk()
            ->assertViewHas('faq', fn ($row) => $row->is($faq));
        $this->put(route('admin.faqs.update', $faq), [
            'question' => 'Cách đổi hàng?', 'answer' => 'Gửi yêu cầu.', 'category' => 'return',
        ])->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertFalse($faq->refresh()->is_active);
        $this->assertSame('return', $faq->category);
        $this->assertSame(0, $faq->sort_order);
        $this->get(route('faq.index'))->assertOk()->assertViewHas('faqs', fn ($groups) => $groups->isEmpty());
        $this->delete(route('admin.faqs.destroy', $faq))->assertRedirect()->assertSessionHas('success');
        $this->assertModelMissing($faq);
    }

    public function test_guest_sees_active_questions_in_category_and_display_order(): void
    {
        $last = Faq::create($this->data('Last'));
        $first = Faq::create(['sort_order' => 2] + $this->data('First'));
        Faq::create(['is_active' => false] + $this->data('Hidden'));
        Faq::create(['category' => 'order', 'sort_order' => 30] + $this->data('Order'));
        $groups = $this->get(route('faq.index'))->assertOk()->viewData('faqs');
        $this->assertSame(['order', 'shipping'], $groups->keys()->all());
        $this->assertSame([$first->id, $last->id], $groups['shipping']->pluck('id')->all());
    }

    public function test_admin_search_combines_answer_category_and_visibility(): void
    {
        $this->signInAs();
        $target = Faq::create(['is_active' => false] + $this->data());
        Faq::create($this->data('Active'));
        Faq::create(['category' => 'account', 'is_active' => false] + $this->data('Other'));
        Faq::create(['answer' => 'No match', 'is_active' => false] + $this->data('Unrelated'));
        $this->get(route('admin.faqs.index', [
            'q' => 'Tra cứu', 'category' => 'shipping', 'active_state' => 'inactive',
        ]))->assertOk()->assertViewHas('faqs', fn ($rows) => $rows->total() === 1 && $rows->first()->is($target))
            ->assertViewHas('counts', ['all' => 4, 'active' => 1, 'inactive' => 3]);
    }

    public static function invalidQuestions(): array
    {
        return [
            ['question', ' '], ['answer', ''], ['category', 'invalid'],
            ['sort_order', -1], ['sort_order', 65536], ['is_active', 'invalid'],
        ];
    }

    #[DataProvider('invalidQuestions')]
    public function test_invalid_question_cannot_be_published(string $field, mixed $value): void
    {
        $this->signInAs();
        $this->postJson(route('admin.faqs.store'), [$field => $value] + $this->data())
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('faqs', 0);
    }
}
