<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 1. Ensure SQLite database exists
        if (config('database.default') === 'sqlite') {
            $database = config('database.connections.sqlite.database');
            if ($database && !file_exists($database) && $database !== ':memory:') {
                touch($database);
            }
        }

        // 2. Fallback for Cache and Session if tables are missing
        try {
            $schema = \Illuminate\Support\Facades\Schema::connection(config('database.default'));
            
            // Fallback for Cache
            if (config('cache.default') === 'database' && !$schema->hasTable(config('cache.stores.database.table', 'cache'))) {
                config(['cache.default' => 'file']);
            }

            // Fallback for Session
            if (config('session.driver') === 'database' && !$schema->hasTable(config('session.table', 'sessions'))) {
                config(['session.driver' => 'file']);
            }
        } catch (\Throwable $e) {
            // Silently fail if database connection itself fails, 
            // allowing the app to potentially boot for other purposes (like Artisan)
        }
    }
}
