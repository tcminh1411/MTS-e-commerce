<?php

namespace App\Console\Commands;

use App\Support\TrustedProxies;
use Illuminate\Console\Command;

class ProductionCheck extends Command
{
    protected $signature = 'production:check';

    protected $description = 'Kiểm tra cấu hình production, không hiển thị giá trị bí mật';

    public function handle(): int
    {
        $https = static fn ($url) => is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
            && parse_url($url, PHP_URL_SCHEME) === 'https';
        $base = rtrim((string) config('app.url'), '/');
        $checks = [
            'APP_ENV' => config('app.env') === 'production',
            'APP_DEBUG' => config('app.debug') === false,
            'APP_KEY' => filled(config('app.key')),
            'APP_URL' => $https(config('app.url')),
            'SESSION_SECURE_COOKIE' => config('session.secure') === true,
            'SESSION_HTTP_ONLY' => config('session.http_only') === true,
            'SESSION_SAME_SITE' => strtolower((string) config('session.same_site')) === 'lax',
            'SESSION_DRIVER' => ! in_array(config('session.driver'), ['array', null], true),
            'CACHE_STORE' => ! in_array(config('cache.default'), ['array', 'null', null], true),
            'QUEUE_CONNECTION' => ! in_array(config('queue.default'), ['null', 'sync', null], true),
            'MAIL_MAILER' => ! in_array(config('mail.default'), ['array', 'log', null], true),
            'TRUSTED_PROXIES' => config('trustedproxy.valid', true) && TrustedProxies::valid(config('trustedproxy.proxies')),
            'VNPAY_URL' => $https(config('vnpay.url')) && ! str_contains(strtolower(config('vnpay.url')), 'sandbox'),
            'VNPAY_TMN_CODE' => filled(config('vnpay.tmn_code')),
            'VNPAY_HASH_SECRET' => filled(config('vnpay.hash_secret')),
            'VNPAY_RETURN_URL' => config('vnpay.return_url') === $base.'/vnpay/return',
            'VNPAY_IPN_URL' => config('vnpay.ipn_url') === $base.'/vnpay/ipn',
        ];
        foreach ($checks as $key => $ok) {
            if (! $ok) {
                $this->error("Cần kiểm tra $key");
            }
        }

        if (in_array(false, $checks, true)) {
            return self::FAILURE;
        }
        $this->info('Cấu hình đạt các kiểm tra tĩnh.');

        return self::SUCCESS;
    }
}
