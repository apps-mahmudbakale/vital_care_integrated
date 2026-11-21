<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('branch_settings', 'show_dialysis')) {
                $table->boolean('show_dialysis')->default(false)->after('show_antenatal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            if (Schema::hasColumn('branch_settings', 'show_dialysis')) {
                $table->dropColumn('show_dialysis');
            }
        });
    }
};
