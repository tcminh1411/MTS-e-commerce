<?php

namespace App\Providers;

use App\Models\Page;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Đăng ký view composer và dịch vụ dùng chung của ứng dụng. */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (
            app()->environment('local')
            && str_ends_with(request()->getHost(), '.trycloudflare.com')
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        View::composer('layouts.storefront', function ($view) {
            $view->with('footerPages', Page::active()->footer()
                ->orderBy('footer_sort')
                ->orderBy('id')
                ->get());
        });
    }
}
