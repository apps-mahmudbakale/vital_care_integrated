<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Contracts\CoverageService::class,
            \App\Services\AntenatalService::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Manually register Livewire components if needed
        try {
            \Livewire\Livewire::component('settings.icd10-manager', \App\Livewire\Settings\Icd10Manager::class);
            \Livewire\Livewire::component('ris.worklist', \App\Livewire\Ris\RisWorklist::class);
        } catch (\Throwable $e) {
            // Component registration failed, but continue
        }

        // 1. Ensure SQLite database exists
        if (config('database.default') === 'sqlite') {
            $database = config('database.connections.sqlite.database');
            if ($database && !file_exists($database) && $database !== ':memory:') {
                touch($database);
            }
        }

        // 2. Fallback for Cache and Session if tables are missing
        try {
            $connection = config('database.default');
            $schema = \Illuminate\Support\Facades\Schema::connection($connection);
            
            // Fallback for Cache
            if (config('cache.default') === 'database' && !$schema->hasTable(config('cache.stores.database.table', 'cache'))) {
                config(['cache.default' => 'file']);
            }

            // Fallback for Session
            if (config('session.driver') === 'database' && !$schema->hasTable(config('session.table', 'sessions'))) {
                config(['session.driver' => 'file']);
            }

            // 3. Auto-Migrate if 'users' table is missing (specifically for SQLite cloud environments)
            if ($connection === 'sqlite' && !app()->runningInConsole() && !$schema->hasTable('users')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            }
        } catch (\Throwable $e) {
            // Silently fail if database connection itself fails, 
            // allowing the app to potentially boot for other purposes (like Artisan)
        }
    }
}
