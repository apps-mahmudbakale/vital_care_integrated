<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Illuminate\Support\Facades\DB;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (!DB::table('settings')->where('group', 'system')->where('name', 'show_ophthalmology')->exists()) {
            $this->migrator->add('system.show_ophthalmology', false);
        }
        if (!DB::table('settings')->where('group', 'system')->where('name', 'show_dental')->exists()) {
            $this->migrator->add('system.show_dental', false);
        }
    }
};
