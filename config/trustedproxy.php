<?php

use App\Support\TrustedProxies;

return TrustedProxies::settings((string) env('TRUSTED_PROXIES', ''));
