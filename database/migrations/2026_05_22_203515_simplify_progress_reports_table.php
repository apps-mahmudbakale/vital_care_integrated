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
            // Drop unnecessary columns
            $table->dropColumn(['clinical_findings', 'assessment', 'status']);
            
            // Rename 'report' to 'note'
            $table->renameColumn('report', 'note');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('progress_reports', function (Blueprint $table) {
            // Rename back
            $table->renameColumn('note', 'report');
            
            // Add back the dropped columns
            $table->text('clinical_findings')->nullable()->after('treatment_plan');
            $table->text('assessment')->nullable()->after('clinical_findings');
            $table->string('status')->default('active')->after('assessment');
        });
    }
};
