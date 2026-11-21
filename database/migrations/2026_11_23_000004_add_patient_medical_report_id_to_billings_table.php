<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasColumn('billings', 'patient_medical_report_id')) {
                $table->foreignId('patient_medical_report_id')
                    ->nullable()
                    ->after('dialysis_session_id')
                    ->constrained('patient_medical_reports')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (Schema::hasColumn('billings', 'patient_medical_report_id')) {
                $table->dropConstrainedForeignId('patient_medical_report_id');
            }
        });
    }
};
