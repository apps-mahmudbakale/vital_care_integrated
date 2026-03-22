<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiologist_earnings', function (Blueprint $table) {
            $table->foreignId('ris_report_id')->nullable()->constrained('ris_reports')->nullOnDelete()->after('radiology_result_id');
        });
    }

    public function down(): void
    {
        Schema::table('radiologist_earnings', function (Blueprint $table) {
            $table->dropForeignIdFor('ris_reports');
        });
    }
};
