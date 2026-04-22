<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

class AddHrAndBranchesToSystemSettings extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('system.show_hr', false);
        $this->migrator->add('system.show_branches', false);
    }
}
