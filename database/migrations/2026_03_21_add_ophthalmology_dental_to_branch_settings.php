<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('branch_settings', 'show_ophthalmology')) {
                $table->boolean('show_ophthalmology')->default(false)->after('ris_mode_enabled');
            }
            if (!Schema::hasColumn('branch_settings', 'show_dental')) {
                $table->boolean('show_dental')->default(false)->after('show_ophthalmology');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            $table->dropColumn(['show_ophthalmology', 'show_dental']);
        });
    }
};
