<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dental procedures/services
        if (!Schema::hasTable('dental_procedures')) {
            Schema::create('dental_procedures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            });
        }

        // Dental patient records
        if (!Schema::hasTable('dental_records')) {
            Schema::create('dental_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('visit_date');
            
            // Chief complaint
            $table->text('chief_complaint')->nullable();
            
            // Intraoral examination
            $table->text('intraoral_examination')->nullable();
            
            // Extraoral examination
            $table->text('extraoral_examination')->nullable();
            
            // Periodontal status
            $table->text('periodontal_status')->nullable();
            
            // Occlusion
            $table->text('occlusion')->nullable();
            
            // Tooth findings (JSON for detailed tooth-by-tooth notes)
            $table->json('tooth_findings')->nullable();
            
            // Diagnosis
            $table->text('diagnosis')->nullable();
            
            // Treatment plan
            $table->text('treatment_plan')->nullable();
            
            // Radiographs taken
            $table->text('radiographs')->nullable();
            
            // Medications prescribed
            $table->text('medications')->nullable();
            
            // Follow-up
            $table->date('follow_up_date')->nullable();
            $table->text('follow_up_notes')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            });
        }

        // Dental procedures performed
        if (!Schema::hasTable('dental_procedures_performed')) {
            Schema::create('dental_procedures_performed', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dental_record_id');
            $table->unsignedBigInteger('procedure_id');
            $table->string('tooth_number')->nullable(); // FDI notation (11-48)
            $table->text('notes')->nullable();
            $table->string('status')->default('completed'); // completed, pending, cancelled
            $table->timestamps();
            
            $table->foreign('dental_record_id', 'dpp_record_fk')
                ->references('id')->on('dental_records')->cascadeOnDelete();
            $table->foreign('procedure_id', 'dpp_procedure_fk')
                ->references('id')->on('dental_procedures')->cascadeOnDelete();
            });
        }

        // Dental prescriptions
        if (!Schema::hasTable('dental_prescriptions')) {
            Schema::create('dental_prescriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dental_record_id');
            $table->string('medication_name');
            $table->string('strength')->nullable();
            $table->string('form')->nullable(); // tablet, capsule, liquid, etc.
            $table->string('frequency')->nullable();
            $table->integer('duration_days')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
            
            $table->foreign('dental_record_id', 'dp_record_fk')
                ->references('id')->on('dental_records')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dental_prescriptions');
        Schema::dropIfExists('dental_procedures_performed');
        Schema::dropIfExists('dental_records');
        Schema::dropIfExists('dental_procedures');
    }
};
