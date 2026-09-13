<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('progress_reports', function (Blueprint $table) {
            $table->text('treatment_plan')->nullable()->after('report');
            $table->text('clinical_findings')->nullable()->after('treatment_plan');
            $table->text('assessment')->nullable()->after('clinical_findings');
            $table->string('status')->default('active')->after('assessment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_reports', function (Blueprint $table) {
            $table->dropColumn(['treatment_plan', 'clinical_findings', 'assessment', 'status']);
        });
    }
};
