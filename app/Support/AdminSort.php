<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;

final class AdminSort
{
    /** @param array<int|string, string|Closure> $columns */
    public static function apply(Builder $query, array $columns, bool $defaultHasKey = false): void
    {
        $key = request()->query('sort');
        $field = is_string($key) || is_int($key) ? ($columns[$key] ?? null) : null;
        $direction = request()->query('direction') === 'asc' ? 'asc' : 'desc';

        if ($field !== null) {
            $query->reorder()->orderBy($field instanceof Closure ? $field() : $field, $direction);
        }

        // A unique final key prevents ties from moving between pages.
        if ($field !== 'id' && ($field !== null || ! $defaultHasKey)) {
            $query->orderByDesc($query->getModel()->getQualifiedKeyName());
        }
    }
}
