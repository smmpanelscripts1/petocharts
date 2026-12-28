<?php

$panel = getenv('PTERODACTYL_PATH') ?: '/var/www/pterodactyl';
require $panel . '/vendor/autoload.php';
$app = require $panel . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$lib = '/blueprint_extensions/petocharts/lib';
if (!is_file($lib . '/LiveStats.php')) {
    exit(0);
}
require_once $lib . '/StatsStore.php';
require_once $lib . '/LiveStats.php';

$lock = fopen(dirname(PetoCharts\StatsStore::path()) . '/cron.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0);
}

try {
    PetoCharts\LiveStats::collect();
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
