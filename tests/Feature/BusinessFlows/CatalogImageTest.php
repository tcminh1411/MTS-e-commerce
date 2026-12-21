<?php

namespace Tests\Feature\BusinessFlows;

use App\Support\CatalogImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogImageTest extends TestCase
{
    public function test_external_or_missing_image_has_no_local_sources(): void
    {
        $this->assertSame('', CatalogImage::srcset(null));
        $this->assertSame('', CatalogImage::srcset('https://external.example.test/phone.png'));
        $this->assertSame('', CatalogImage::srcset(asset('storage-other/phone.png')));
    }

    public function test_encoded_paths_resolve_multiple_widths_from_one_request_snapshot(): void
    {
        $original = storage_path();
        $root = sys_get_temp_dir().'/catalog-'.Str::uuid();
        $base = rtrim(asset('storage'), '/').'/';
        $index = $root.'/app/mts-webp.json';
        try {
            File::ensureDirectoryExists($root.'/app');
            $this->app->useStoragePath($root);
            File::put($index, json_encode([
                'phones/blue phone.png' => ['files' => [320 => 'small.webp', 640 => 'large.webp']],
            ], JSON_THROW_ON_ERROR));
            $url = $base.'phones/blue%20phone.png';
            $expected = $base.'mts-webp/small.webp 320w, '.$base.'mts-webp/large.webp 640w';
            $this->assertSame($expected, CatalogImage::srcset($url));
            File::delete($index);
            $this->assertSame($expected, CatalogImage::srcset($url));
            $this->assertSame('', CatalogImage::srcset($base.'unknown.png'));
            request()->attributes->remove(CatalogImage::class);
            $this->assertSame('', CatalogImage::srcset($url));
        } finally {
            request()->attributes->remove(CatalogImage::class);
            $this->app->useStoragePath($original);
            File::deleteDirectory($root);
        }
    }
}
