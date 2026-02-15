<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

// Set environment to use sqlite and database cache
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=' . __DIR__ . '/repro.sqlite');
putenv('CACHE_STORE=database');

// Create empty sqlite file
touch(__DIR__ . '/repro.sqlite');

try {
    echo "Attempting to run migrate command...\n";
    $exitCode = Artisan::call('migrate:status', ['--database' => 'sqlite']);
    echo "Command finished with exit code: $exitCode\n";
    echo Artisan::output();
} catch (\Exception $e) {
    echo "Caught exception: " . $e->getMessage() . "\n";
} finally {
    unlink(__DIR__ . '/repro.sqlite');
}
