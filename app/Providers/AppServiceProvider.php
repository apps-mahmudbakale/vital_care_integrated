<?php

namespace App\Providers;

use App\Observers\ServiceItemObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Contracts\CoverageService::class,
            \App\Services\AntenatalService::class
        );
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // ── Auto-register new services into service_items + service_item_costs ──
        // Any time a service model is created, the observer writes a ServiceItem
        // catalogue entry and a ServiceItemCost row for the default plan.
        $observedModels = [
            \App\Models\LabTest::class,
            \App\Models\Drug::class,
            \App\Models\RadiologyTest::class,
            \App\Models\Procedure::class,
            \App\Models\Consumable::class,
            \App\Models\Bed::class,
            \App\Models\Specialty::class,
            \App\Models\Dialysis::class,
            \App\Models\DentalProcedure::class,
            \App\Models\OphthalmologyProcedure::class,
        ];

        foreach ($observedModels as $model) {
            $model::observe(ServiceItemObserver::class);
        }

        // Manually register Livewire components
        try {
            \Livewire\Livewire::component('settings.icd10-manager', \App\Livewire\Settings\Icd10Manager::class);
            \Livewire\Livewire::component('ris.worklist', \App\Livewire\Ris\RisWorklist::class);
        } catch (\Throwable $e) {
            //
        }

        // Ensure SQLite database file exists
        if (config('database.default') === 'sqlite') {
            $database = config('database.connections.sqlite.database');
            if ($database && !file_exists($database) && $database !== ':memory:') {
                touch($database);
            }
        }

        // Fallback drivers when tables are missing (early boot / fresh install)
        try {
            $connection = config('database.default');
            $schema     = \Illuminate\Support\Facades\Schema::connection($connection);

            if (config('cache.default') === 'database' && !$schema->hasTable(config('cache.stores.database.table', 'cache'))) {
                config(['cache.default' => 'file']);
            }

            if (config('session.driver') === 'database' && !$schema->hasTable(config('session.table', 'sessions'))) {
                config(['session.driver' => 'file']);
            }

            // Auto-migrate on SQLite when users table is missing (cloud / container boot)
            if ($connection === 'sqlite' && !app()->runningInConsole() && !$schema->hasTable('users')) {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            }
        } catch (\Throwable $e) {
            // Silently ignore — database may not be ready yet
        }
    }
}
