<?php

// Laravel reads this setting in TrustProxies after configuration has loaded.
return [
    'proxies' => trim((string) env('TRUSTED_PROXIES', '')) ?: [],
];
