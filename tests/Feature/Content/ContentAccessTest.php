<?php

namespace Tests\Feature\Content;

use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use PHPUnit\Framework\Attributes\DataProvider;

class ContentAccessTest extends ContentTestCase
{
    public static function resources(): array
    {
        return [
            ['faqs', Faq::class, ['question' => 'Question', 'answer' => 'Answer', 'category' => 'order']],
            ['pages', Page::class, ['title' => 'Terms', 'slug' => 'terms', 'body' => 'Text']],
            ['posts', Post::class, ['title' => 'News', 'slug' => 'news', 'body' => 'Text', 'status' => 'draft']],
            ['post_categories', PostCategory::class, ['name' => 'Guides', 'slug' => 'guides']],
        ];
    }

    #[DataProvider('resources')]
    public function test_sales_role_cannot_view_or_change_admin_content(string $resource, string $model, array $data): void
    {
        $this->signInAs('sales');
        $row = $model::create($data);
        $before = $row->fresh()->getAttributes();
        $prefix = 'admin.'.$resource.'.';
        $this->get(route($prefix.'index'))->assertForbidden();
        $this->post(route($prefix.'store'), $data)->assertForbidden();
        $this->put(route($prefix.'update', $row), $data)->assertForbidden();
        $this->delete(route($prefix.'destroy', $row))->assertForbidden();
        $this->assertSame($before, $model::sole()->getAttributes());
    }
}
