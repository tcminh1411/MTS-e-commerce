<?php

namespace App\Providers;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use LogicException;

/** Đăng ký view composer và dịch vụ dùng chung của ứng dụng. */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->beforeResolving(Seeder::class, function (string $class) {
            if ($this->app->environment('local', 'testing')) {
                return;
            }
            $name = class_basename($class);
            if (str_starts_with($name, 'Demo') || in_array($name, ['RoleAccountSeeder', 'UserSeeder', 'TestingSeeder', 'CouponSeeder'], true)) {
                throw new LogicException('Seeder dữ liệu mẫu chỉ dùng trong local hoặc testing.');
            }
        });
    }

    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());

        if (
            app()->environment('local')
            && str_ends_with(request()->getHost(), '.trycloudflare.com')
        ) {
            URL::forceScheme('https');
        }
        View::composer('layouts.storefront', function ($view) {
            $view->with('footerPages', Page::active()->footer()
                ->orderBy('footer_sort')
                ->orderBy('id')
                ->get());
        });
    }
}
