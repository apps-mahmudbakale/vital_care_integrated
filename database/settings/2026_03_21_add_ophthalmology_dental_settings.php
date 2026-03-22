<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('system.show_ophthalmology', false);
        $this->migrator->add('system.show_dental', false);
    }
};
