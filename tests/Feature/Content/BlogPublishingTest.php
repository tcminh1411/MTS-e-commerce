<?php

namespace Tests\Feature\Content;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;

class BlogPublishingTest extends ContentTestCase
{
    private const DATA = ['title' => 'Buying Guide', 'body' => 'Body text', 'status' => 'published'];

    private function category(string $slug = 'guides', bool $active = true): PostCategory
    {
        return PostCategory::create(['slug' => $slug, 'name' => ucfirst($slug), 'is_active' => $active]);
    }

    private function article(string $slug, PostCategory $category, array $changes = []): Post
    {
        return Post::create($changes + [
            'slug' => $slug, 'post_category_id' => $category->id, 'published_at' => now()->subDay(),
        ] + self::DATA);
    }

    public function test_scheduled_article_is_private_until_its_exact_publication_time(): void
    {
        $this->freezeSecond();
        $at = now()->addHour();
        $article = $this->article('scheduled', $this->category(), ['published_at' => $at]);
        $url = route('blog.show', $article);
        $this->travelTo($at->copy()->subSecond());
        $this->get(route('blog.index'))->assertOk()->assertViewHas('posts', fn ($p) => $p->total() === 0);
        $this->get($url)->assertNotFound();
        $this->assertSame(0, $article->fresh()->view_count);
        $this->travelTo($at);
        $this->get($url)->assertOk()->assertViewHas('post', fn ($p) => $p->is($article));
        $this->assertSame(1, $article->fresh()->view_count);
        $this->get(route('blog.index'))->assertOk()->assertViewHas('posts', fn ($p) => $p->total() === 1);
        $this->assertSame(1, $article->fresh()->view_count);
    }

    public function test_search_matches_excerpt_and_excludes_drafts_and_other_categories(): void
    {
        $category = $this->category();
        $target = $this->article('guide', $category, ['excerpt' => 'OLED']);
        $draft = $this->article('draft', $category, ['title' => 'OLED', 'status' => 'draft']);
        $this->article('other', $this->category('news'), ['title' => 'OLED']);
        $this->article('unrelated', $category);
        $this->get(route('blog.index', ['q' => 'OLED', 'category' => 'guides']))
            ->assertOk()->assertViewHas('posts', fn ($p) => $p->total() === 1 && $p->first()->is($target));
        $this->get(route('blog.show', $draft))->assertNotFound();
        $this->assertSame(0, $draft->fresh()->view_count);
    }

    public function test_inactive_category_is_absent_from_filters_and_cannot_be_selected(): void
    {
        $hidden = $this->category('hidden', false);
        $this->article('archived', $hidden);
        $this->get(route('blog.index', ['category' => 'hidden']))->assertOk()
            ->assertViewHas('categories', fn ($rows) => ! $rows->contains($hidden))
            ->assertViewHas('posts', fn ($p) => $p->total() === 0);
    }

    public function test_related_articles_are_the_three_latest_other_publications_in_same_category(): void
    {
        $category = $this->category();
        $current = $this->article('current', $category, ['published_at' => now()]);
        $this->article('future', $category, ['published_at' => now()->addDay()]);
        $this->article('elsewhere', $this->category('news'), ['published_at' => now()]);
        foreach (range(1, 4) as $days) {
            $this->article('guide-'.$days, $category, ['published_at' => now()->subDays($days)]);
        }
        $this->get(route('blog.show', $current))->assertOk()
            ->assertViewHas('related', fn ($rows) => $rows->pluck('slug')->all() === ['guide-1', 'guide-2', 'guide-3']);
    }

    public function test_editing_published_article_preserves_date_until_withdrawn(): void
    {
        $this->signInAs();
        $this->freezeSecond();
        $index = route('admin.posts.index');
        $this->get(route('admin.posts.create'))->assertOk();
        $this->post(route('admin.posts.store'), self::DATA)->assertRedirect($index)->assertSessionHasNoErrors();
        $article = Post::sole();
        $this->assertSame('buying-guide', $article->slug);
        $this->assertTrue($article->published_at->equalTo(now()));
        $first = $article->published_at;
        $this->travel(1)->day();
        $this->get(route('admin.posts.edit', $article))->assertOk()->assertViewHas('post', fn ($p) => $p->is($article));
        $this->put(route('admin.posts.update', $article), ['slug' => $article->slug, 'title' => 'Updated'] + self::DATA)
            ->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertTrue($article->refresh()->published_at->equalTo($first));
        $this->put(route('admin.posts.update', $article), ['status' => 'draft'] + self::DATA)
            ->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertNull($article->refresh()->published_at);
        $this->get(route('blog.show', $article))->assertNotFound();
    }

    public function test_admin_date_range_includes_last_second_of_selected_day(): void
    {
        $this->signInAs();
        $category = $this->category();
        $this->post(route('admin.posts.store'), [
            'post_category_id' => $category->id, 'slug' => 'screen-test', 'published_at' => '2026-12-01 23:59:59',
        ] + self::DATA)->assertSessionHasNoErrors();
        $this->article('screen-next', $category, ['published_at' => '2026-12-02 00:00:00']);
        $this->article('screen-old', $category, ['published_at' => '2026-11-30 23:59:59']);
        $this->get(route('admin.posts.index', [
            'q' => 'screen', 'category' => $category->id, 'status' => 'published',
            'date_from' => '2026-12-01', 'date_to' => '2026-12-01',
        ]))->assertOk()->assertViewHas('posts', fn ($p) => $p->total() === 1 && $p->first()->slug === 'screen-test');
    }

    public function test_replacing_thumbnail_removes_only_the_old_local_file(): void
    {
        $this->signInAs();
        $disk = Storage::fake('public');
        $disk->put('posts/keep.png', 'unrelated');
        $this->post(route('admin.posts.store'), [
            'thumbnail_file' => UploadedFile::fake()->image('cover.png'),
        ] + self::DATA)->assertSessionHasNoErrors();
        $post = Post::sole();
        $path = $post->thumbnail;
        $disk->assertExists($path);
        $url = route('admin.posts.update', $post);
        $this->put($url, self::DATA)->assertSessionHasNoErrors();
        $this->assertSame($path, $post->fresh()->thumbnail);
        $disk->assertExists($path);
        $remote = 'https://images.example.test/cover.jpg';
        $this->put($url, ['thumbnail_url' => $remote] + self::DATA)->assertSessionHasNoErrors();
        $disk->assertMissing($path);
        $this->assertSame($remote, $post->fresh()->thumbnail_url);
        $this->put($url, ['thumbnail_file' => UploadedFile::fake()->image('next.png')] + self::DATA)
            ->assertSessionHasNoErrors();
        $next = $post->fresh()->thumbnail;
        $disk->assertExists($next);
        $this->delete(route('admin.posts.destroy', $post))->assertRedirect(route('admin.posts.index'));
        $this->assertModelMissing($post);
        $disk->assertMissing($next);
        $disk->assertExists('posts/keep.png');
    }

    public static function invalidArticles(): array
    {
        return [
            ['status', 'unknown'], ['post_category_id', 999999], ['published_at', 'bad-date'],
            ['thumbnail_url', 'invalid'], ['slug', 'Bad slug'], ['body', ''],
        ];
    }

    #[DataProvider('invalidArticles')]
    public function test_incorrect_publication_data_does_not_create_article(string $field, mixed $value): void
    {
        $this->signInAs();
        $this->postJson(route('admin.posts.store'), [$field => $value] + self::DATA)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('posts', 0);
    }

    public function test_removing_category_preserves_its_articles(): void
    {
        $this->signInAs();
        $index = route('admin.post_categories.index');
        $this->get(route('admin.post_categories.create'))->assertOk();
        $this->post(route('admin.post_categories.store'), ['name' => 'New Guides', 'is_active' => true])
            ->assertRedirect($index)->assertSessionHasNoErrors();
        $category = PostCategory::sole();
        $this->assertSame('new-guides', $category->slug);
        $article = $this->article('example', $category);
        $this->get(route('admin.post_categories.edit', $category))->assertOk()
            ->assertViewHas('category', fn ($row) => $row->is($category));
        $this->put(route('admin.post_categories.update', $category), ['name' => 'Archive', 'slug' => 'old-guides'])
            ->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertFalse($category->refresh()->is_active);
        $this->get(route('admin.post_categories.index', ['q' => 'old-guides', 'status' => 'inactive']))
            ->assertOk()->assertViewHas('categories', fn ($p) => $p->total() === 1 && (int) $p->first()->posts_count === 1);
        $this->delete(route('admin.post_categories.destroy', $category))->assertRedirect($index);
        $this->assertModelMissing($category);
        $this->assertNull($article->refresh()->post_category_id);
        $this->get(route('blog.show', $article))->assertOk();
    }
}
