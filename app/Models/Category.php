<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Đại diện dữ liệu danh mục sản phẩm và các quan hệ liên quan. */
class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'image_url',
        'sort_order',
        'is_active',
        'meta_title',
        'meta_description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    /**
     * URL đầy đủ của ảnh — hỗ trợ cả URL external (http) và path storage local.
     */
    public function getImageUrlFullAttribute(): ?string
    {
        $v = $this->image_url;
        if (empty($v)) {
            return null;
        }

        return str_starts_with($v, 'http') ? $v : asset('storage/'.$v);
    }

    public function scopeRoot($q)
    {
        return $q->whereNull('parent_id');
    }

    /**
     * @return array<int, Category>
     */
    public static function treeForSelect(?int $excludeId = null): array
    {
        $categories = static::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'parent_id']);

        $childrenByParent = [];
        foreach ($categories as $category) {
            $parentKey = $category->parent_id === null ? 'root' : (string) $category->parent_id;
            $childrenByParent[$parentKey][] = $category;
        }

        $visited = [];
        $flatten = function (?int $parentId, string $prefix) use (
            &$flatten,
            &$visited,
            $childrenByParent,
            $excludeId
        ): array {
            $parentKey = $parentId === null ? 'root' : (string) $parentId;
            $result = [];

            foreach ($childrenByParent[$parentKey] ?? [] as $category) {
                if ($category->id === $excludeId || isset($visited[$category->id])) {
                    continue;
                }
                $visited[$category->id] = true;
                $category->display_name = $prefix.$category->name;
                $result[] = $category;
                $result = array_merge($result, $flatten($category->id, $prefix.'---'));
            }

            return $result;
        };

        return $flatten(null, '');
    }

    public static function getAllIdsWithChildren(array $categoryIds): array
    {
        if (empty($categoryIds)) {
            return [];
        }
        $allIds = static::whereIn('id', $categoryIds)
            ->orWhereIn('parent_id', $categoryIds)
            ->pluck('id')
            ->all();
        $childrenIds = static::whereIn('parent_id', $allIds)->pluck('id')->all();
        return array_unique(array_merge($allIds, $childrenIds));
    }
}
