<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (!DB::table('settings')->where('group', 'system')->where('name', 'show_antenatal')->exists()) {
            $this->migrator->add('system.show_antenatal', false);
        }
    }
};
