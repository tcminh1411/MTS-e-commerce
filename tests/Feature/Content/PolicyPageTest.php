<?php

namespace Tests\Feature\Content;

use App\Models\Page;
use PHPUnit\Framework\Attributes\DataProvider;

class PolicyPageTest extends ContentTestCase
{
    private const DATA = ['title' => 'Return Policy', 'body' => 'Policy text', 'is_active' => true];

    public function test_only_active_pages_can_be_opened_by_direct_link(): void
    {
        $visible = Page::create(['slug' => 'visible', 'show_in_footer' => false] + self::DATA);
        $hidden = Page::create(['slug' => 'hidden', 'is_active' => false, 'show_in_footer' => true] + self::DATA);
        $this->get(route('page.show', $visible))->assertOk()->assertViewHas('page', fn ($p) => $p->is($visible));
        $this->get(route('page.show', $hidden))->assertNotFound();
        $this->assertFalse(Page::active()->footer()->exists());
    }

    public function test_update_keeps_own_slug_and_clears_unchecked_flags(): void
    {
        $this->signInAs();
        $index = route('admin.pages.index');
        $this->get(route('admin.pages.create'))->assertOk();
        $this->post(route('admin.pages.store'), ['show_in_footer' => true, 'footer_sort' => 3] + self::DATA)
            ->assertRedirect($index)->assertSessionHasNoErrors();
        $page = Page::active()->footer()->sole();
        $this->assertSame('return-policy', $page->slug);
        $this->get(route('admin.pages.edit', $page))->assertOk()->assertViewHas('page', fn ($p) => $p->is($page));
        $this->put(route('admin.pages.update', $page), [
            'title' => 'Updated', 'body' => 'Updated policy', 'slug' => $page->slug,
        ])->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertFalse($page->refresh()->is_active);
        $this->assertFalse($page->show_in_footer);
        $this->assertSame('return-policy', $page->slug);
        $this->assertSame('Updated policy', $page->body);
        $this->put(route('admin.pages.update', $page), ['title' => 'New Policy'] + self::DATA)
            ->assertRedirect($index);
        $this->assertSame('new-policy', $page->refresh()->slug);
        $this->delete(route('admin.pages.destroy', $page))->assertRedirect($index);
        $this->assertModelMissing($page);
    }

    public function test_generated_slug_avoids_collision_but_duplicate_explicit_slug_is_rejected(): void
    {
        $this->signInAs();
        $url = route('admin.pages.store');
        $this->post($url, self::DATA)->assertSessionHasNoErrors();
        $this->post($url, self::DATA)->assertSessionHasNoErrors();
        $this->assertSame(2, Page::distinct()->count('slug'));
        $this->postJson($url, ['slug' => 'return-policy'] + self::DATA)
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->assertDatabaseCount('pages', 2);
    }

    public function test_footer_filter_excludes_hidden_and_unlisted_matches(): void
    {
        $this->signInAs();
        $this->post(route('admin.pages.store'), ['slug' => 'terms-main', 'show_in_footer' => true] + self::DATA)
            ->assertSessionHasNoErrors();
        Page::create(['slug' => 'terms-inactive', 'is_active' => false, 'show_in_footer' => true] + self::DATA);
        Page::create(['slug' => 'terms-other', 'show_in_footer' => false] + self::DATA);
        Page::create(['slug' => 'contact', 'show_in_footer' => true] + self::DATA);
        $this->get(route('admin.pages.index', ['q' => 'terms', 'status' => 'active', 'footer' => 'yes']))
            ->assertOk()->assertViewHas('pages', fn ($rows) => $rows->total() === 1 && $rows->first()->slug === 'terms-main');
    }

    public static function invalidPages(): array
    {
        return [['slug', 'Bad Slug'], ['body', ''], ['footer_sort', 10000], ['meta_description', str_repeat('a', 501)]];
    }

    #[DataProvider('invalidPages')]
    public function test_invalid_update_preserves_published_page(string $field, mixed $value): void
    {
        $this->signInAs();
        $page = Page::create(['slug' => 'original'] + self::DATA);
        $before = $page->fresh()->getAttributes();
        $this->putJson(route('admin.pages.update', $page), [$field => $value, 'title' => 'Changed'] + self::DATA)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($before, $page->fresh()->getAttributes());
    }
}
