<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (!$this->migrator->exists('system.billing_mode')) {
            $this->migrator->add('system.billing_mode', 'pre_paid');
        }
    }
};
