<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ophthalmology procedures/services
        if (!Schema::hasTable('ophthalmology_procedures')) {
            Schema::create('ophthalmology_procedures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 15, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            });
        }

        // Ophthalmology patient records
        if (!Schema::hasTable('ophthalmology_records')) {
            Schema::create('ophthalmology_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('visit_date');
            
            // Chief complaint
            $table->text('chief_complaint')->nullable();
            
            // Visual acuity
            $table->string('va_od')->nullable(); // Right eye
            $table->string('va_os')->nullable(); // Left eye
            $table->string('va_ou')->nullable(); // Both eyes
            
            // Refraction
            $table->string('refraction_od')->nullable();
            $table->string('refraction_os')->nullable();
            
            // Intraocular pressure
            $table->decimal('iop_od', 5, 2)->nullable();
            $table->decimal('iop_os', 5, 2)->nullable();
            
            // Slit lamp findings
            $table->text('slit_lamp_findings')->nullable();
            
            // Fundus examination
            $table->text('fundus_examination')->nullable();
            
            // Diagnosis
            $table->text('diagnosis')->nullable();
            
            // Treatment plan
            $table->text('treatment_plan')->nullable();
            
            // Medications prescribed
            $table->text('medications')->nullable();
            
            // Follow-up
            $table->date('follow_up_date')->nullable();
            $table->text('follow_up_notes')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            });
        }

        // Ophthalmology procedures performed
        if (!Schema::hasTable('ophthalmology_procedures_performed')) {
            Schema::create('ophthalmology_procedures_performed', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ophthalmology_record_id');
            $table->unsignedBigInteger('procedure_id');
            $table->text('notes')->nullable();
            $table->string('status')->default('completed'); // completed, pending, cancelled
            $table->timestamps();
            
            $table->foreign('ophthalmology_record_id', 'opp_record_fk')
                ->references('id')->on('ophthalmology_records')->cascadeOnDelete();
            $table->foreign('procedure_id', 'opp_procedure_fk')
                ->references('id')->on('ophthalmology_procedures')->cascadeOnDelete();
            });
        }

        // Ophthalmology prescriptions
        if (!Schema::hasTable('ophthalmology_prescriptions')) {
            Schema::create('ophthalmology_prescriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ophthalmology_record_id');
            $table->string('medication_name');
            $table->string('strength')->nullable();
            $table->string('form')->nullable(); // drops, ointment, etc.
            $table->string('eye')->default('both'); // od, os, ou
            $table->string('frequency')->nullable();
            $table->integer('duration_days')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
            
            $table->foreign('ophthalmology_record_id', 'op_record_fk')
                ->references('id')->on('ophthalmology_records')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ophthalmology_prescriptions');
        Schema::dropIfExists('ophthalmology_procedures_performed');
        Schema::dropIfExists('ophthalmology_records');
        Schema::dropIfExists('ophthalmology_procedures');
    }
};
