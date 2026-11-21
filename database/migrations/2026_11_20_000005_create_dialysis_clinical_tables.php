<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $session = function (Blueprint $table) {
            $table->foreignId('dialysis_session_id')->constrained()->cascadeOnDelete();
        };
        $branch = function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
        };
        $author = function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
        };

        Schema::create('dialysis_prescriptions', function (Blueprint $table) use ($session, $branch, $author) {
            $table->id();
            $session($table);
            $branch($table);
            $author($table);
            $table->string('dialyzer_make')->default('Nipro');
            $table->string('dialyzer_model')->nullable();
            $table->decimal('base_sodium_level', 6, 2)->default(140);
            $table->decimal('base_bicarb_level', 6, 2)->default(35);
            $table->string('bfr')->nullable();
            $table->string('dfr')->nullable();
            $table->string('dialysate_bath')->nullable();
            $table->decimal('weight', 8, 2)->nullable();
            $table->string('duration')->nullable();
            $table->enum('primary_access', ['cvc', 'avf', 'avg', 'pdc'])->nullable();
            $table->string('needle_gauge')->nullable();
            $table->string('heparin_bolus')->nullable();
            $table->string('heparin_maint')->nullable();
            $table->string('heparin_stop_time')->nullable();
            $table->string('auto_flow')->default('1.5x');
            $table->string('uf_profiling')->nullable();
            $table->string('sodium_variation_system')->nullable();
            $table->text('justification')->nullable();
            $table->timestamps();

            $table->unique('dialysis_session_id');
        });

        Schema::create('dialysis_machine_infos', function (Blueprint $table) use ($session, $branch, $author) {
            $table->id();
            $session($table);
            $branch($table);
            $author($table);
            $table->foreignId('machine_id')->nullable()->constrained('dialysis_machines')->nullOnDelete();
            $table->string('machine_conductivity')->nullable();
            $table->string('manual_conductivity')->nullable();
            $table->string('machine_temperature')->nullable();
            $table->string('ph')->nullable();
            $table->boolean('alarms_test_passed')->default(false);
            $table->boolean('pressure_holding_test_passed')->default(false);
            $table->boolean('recirculation_performed')->default(false);
            $table->timestamps();

            $table->unique('dialysis_session_id');
        });

        Schema::create('dialysis_treatment_infos', function (Blueprint $table) use ($session, $branch, $author) {
            $table->id();
            $session($table);
            $branch($table);
            $author($table);
            $table->enum('type', ['pre', 'post']);
            $table->decimal('weight', 8, 2)->nullable();
            $table->decimal('systolic', 6, 2)->nullable();
            $table->decimal('diastolic', 6, 2)->nullable();
            $table->decimal('pulse', 6, 2)->nullable();
            $table->decimal('temperature', 6, 2)->nullable();
            $table->decimal('respiration', 6, 2)->nullable();
            $table->text('complaints')->nullable();
            $table->boolean('access_check_performed')->default(false);
            $table->boolean('patent')->default(false);
            $table->boolean('blood_drawn')->default(false);
            $table->decimal('last_post_weight', 8, 2)->nullable();
            $table->string('goal')->nullable();
            $table->string('bolus')->nullable();
            $table->string('clotting_time')->nullable();
            $table->string('actual_ktv')->nullable();
            $table->timestamps();

            $table->unique(['dialysis_session_id', 'type']);
        });

        Schema::create('dialysis_lab_results', function (Blueprint $table) use ($session, $branch, $author) {
            $table->id();
            $session($table);
            $branch($table);
            $author($table);
            $table->enum('type', ['pre', 'post'])->default('pre');
            $table->foreignId('lab_test_id')->constrained()->cascadeOnDelete();
            $table->string('value')->nullable();
            $table->timestamps();

            $table->index(['dialysis_session_id', 'type']);
        });

        Schema::create('dialysis_medications', function (Blueprint $table) use ($session, $branch, $author) {
            $table->id();
            $session($table);
            $branch($table);
            $author($table);
            $table->foreignId('drug_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('generic_id')->nullable()->constrained('drug_generics')->nullOnDelete();
            $table->timestamp('administered_at')->nullable();
            $table->string('dosage')->nullable();
            $table->timestamps();
        });

        Schema::create('dialysis_measurements', function (Blueprint $table) use ($session, $branch, $author) {
            $table->id();
            $session($table);
            $branch($table);
            $author($table);
            $table->foreignId('vital_reference_id')->constrained()->cascadeOnDelete();
            $table->string('value')->nullable();
            $table->string('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dialysis_measurements');
        Schema::dropIfExists('dialysis_medications');
        Schema::dropIfExists('dialysis_lab_results');
        Schema::dropIfExists('dialysis_treatment_infos');
        Schema::dropIfExists('dialysis_machine_infos');
        Schema::dropIfExists('dialysis_prescriptions');
    }
};
