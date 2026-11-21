<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_report_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_medical_report_id')->constrained('patient_medical_reports')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->longText('body');
            $table->string('type')->default('note');
            $table->timestamps();

            $table->index(['patient_medical_report_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_report_notes');
    }
};
