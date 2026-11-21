<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (!DB::table('settings')->where('group', 'system')->where('name', 'show_dialysis')->exists()) {
            $this->migrator->add('system.show_dialysis', false);
        }
    }

    public function down(): void
    {
        if (DB::table('settings')->where('group', 'system')->where('name', 'show_dialysis')->exists()) {
            $this->migrator->delete('system.show_dialysis');
        }
    }
};
