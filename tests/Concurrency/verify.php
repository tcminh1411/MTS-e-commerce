<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || $app->configurationIsCached() || DB::getDriverName() !== 'mysql'
    || DB::getDatabaseName() !== 'mts_isolated_test' || DB::connection()->getConfig('host') !== '127.0.0.1') {
    throw new RuntimeException('Refusing to run outside the isolated test database.');
}
$server = DB::selectOne('SELECT @@hostname AS host, VERSION() AS version, DATABASE() AS db');
if ($server->host !== getenv('DB_CONTAINER') || $server->db !== 'mts_isolated_test' || ! str_starts_with($server->version, '8.4.')) {
    throw new RuntimeException('Unexpected MySQL instance.');
}
echo "Verified isolated MySQL {$server->version}\n";
