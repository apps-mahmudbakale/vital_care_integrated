<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('branch_settings', 'show_medical_reports')) {
                $table->boolean('show_medical_reports')->default(false)->after('show_dialysis');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            if (Schema::hasColumn('branch_settings', 'show_medical_reports')) {
                $table->dropColumn('show_medical_reports');
            }
        });
    }
};
