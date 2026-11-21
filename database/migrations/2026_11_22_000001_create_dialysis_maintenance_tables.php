<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6 machine-maintenance records.
 *
 * Disinfection logs keep an explicit nullable session link: the Cynox form
 * dropped it, so a post-treatment log could never be traced back to its
 * treatment. Machines and disinfection types are attached through pivots.
 * Indexes avoid leading with a foreign-key column so MySQL rollbacks are safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dialysis_malfunction_reports')) {
            Schema::create('dialysis_malfunction_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('dialysis_machine_id')->nullable()->constrained('dialysis_machines')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('severity', 20)->default('medium'); // low, medium, high, critical
                $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
                $table->timestamp('reported_at');
                $table->timestamps();

                $table->index(['status', 'reported_at']);
            });
        }

        if (!Schema::hasTable('dialysis_malfunction_resolutions')) {
            Schema::create('dialysis_malfunction_resolutions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_malfunction_report_id')->constrained('dialysis_malfunction_reports')->cascadeOnDelete()->name('dmr_report_id_fk');
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('description');
                $table->timestamp('resolved_at');
                $table->timestamps();

                $table->index(['resolved_at']);
            });
        }

        if (!Schema::hasTable('dialysis_disinfection_types')) {
            Schema::create('dialysis_disinfection_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('name');
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->index(['active', 'name']);
            });
        }

        if (!Schema::hasTable('dialysis_disinfection_logs')) {
            Schema::create('dialysis_disinfection_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('dialysis_session_id')->nullable()->constrained('dialysis_sessions')->nullOnDelete();
                $table->foreignId('disinfectant_consumable_id')->nullable()->constrained('consumables')->nullOnDelete();
                $table->boolean('complete')->default(false);
                $table->boolean('passed')->default(false);
                $table->foreignId('done_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reviewed_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('comment')->nullable();
                $table->timestamp('performed_at');
                $table->timestamps();

                $table->index(['performed_at']);
            });
        }

        if (!Schema::hasTable('dialysis_disinfection_log_machine')) {
            Schema::create('dialysis_disinfection_log_machine', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_disinfection_log_id')->constrained('dialysis_disinfection_logs')->cascadeOnDelete()->name('ddlm_log_id_fk');
                $table->foreignId('dialysis_machine_id')->constrained('dialysis_machines')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('dialysis_disinfection_log_type')) {
            Schema::create('dialysis_disinfection_log_type', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_disinfection_log_id')->constrained('dialysis_disinfection_logs')->cascadeOnDelete()->name('ddlt_log_id_fk');
                $table->foreignId('dialysis_disinfection_type_id')->constrained('dialysis_disinfection_types')->cascadeOnDelete()->name('ddlt_type_id_fk');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dialysis_disinfection_log_type');
        Schema::dropIfExists('dialysis_disinfection_log_machine');
        Schema::dropIfExists('dialysis_disinfection_logs');
        Schema::dropIfExists('dialysis_disinfection_types');
        Schema::dropIfExists('dialysis_malfunction_resolutions');
        Schema::dropIfExists('dialysis_malfunction_reports');
    }
};
