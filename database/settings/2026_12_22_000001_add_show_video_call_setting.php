<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use Illuminate\Support\Facades\DB;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (!DB::table('settings')->where('group', 'system')->where('name', 'show_video_call')->exists()) {
            $this->migrator->add('system.show_video_call', true);
        }
    }
};
