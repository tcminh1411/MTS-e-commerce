<?php

namespace App\Support;

final class CatalogImage
{
    public static function srcset(?string $url): string
    {
        $base = rtrim(asset('storage'), '/').'/';
        if (! $url || ! str_starts_with($url, $base)) {
            return '';
        }

        $scope = request()->attributes;
        if (! $scope->has(self::class)) {
            $index = storage_path('app/mts-webp.json');
            $scope->set(self::class, is_readable($index)
                ? json_decode(file_get_contents($index), true) ?: []
                : []);
        }

        $key = rawurldecode(substr($url, strlen($base)));
        $files = $scope->get(self::class)[$key]['files'] ?? [];
        $sources = [];
        foreach ($files as $width => $file) {
            $sources[] = $base.'mts-webp/'.$file.' '.(int) $width.'w';
        }

        return implode(', ', $sources);
    }
}
