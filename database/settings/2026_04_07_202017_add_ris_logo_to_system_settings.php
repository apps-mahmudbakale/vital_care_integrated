<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

class AddRisLogoToSystemSettings extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('system.ris_logo', null);
    }
}
