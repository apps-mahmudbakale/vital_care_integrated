<?php

namespace App\Providers;

use App\Services\LicenseService;
use Illuminate\Support\ServiceProvider;

class LicenseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        try {
            // Create the SQLite file if it doesn't exist
            $path = database_path('license.sqlite');
            if (!file_exists($path)) {
                touch($path);
            }
            LicenseService::ensureTables();
        } catch (\Throwable $e) {
            // Fail silently during migrations/artisan commands
        }
    }
}
