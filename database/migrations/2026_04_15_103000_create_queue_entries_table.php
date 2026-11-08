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
        Schema::create('queue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->onDelete('cascade');
            $table->foreignId('appointment_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('department_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('service_type', [
                'consultation',
                'nursing',
                'billing',
                'laboratory',
                'pharmacy',
                'radiology',
                'consumables',
                'vaccination',
            ])->default('consultation');
            $table->unsignedInteger('queue_number')->nullable();
            $table->enum('status', [
                'waiting',
                'in_service',
                'on_hold',
                'completed',
                'cancelled',
            ])->default('waiting');
            $table->enum('priority', ['low', 'normal', 'high', 'emergency'])->default('normal');
            $table->timestamp('check_in_time')->nullable();
            $table->timestamp('queue_entry_time')->useCurrent();
            $table->timestamp('service_start_time')->nullable();
            $table->timestamp('completion_time')->nullable();
            $table->text('hold_reason')->nullable();
            $table->timestamp('held_at')->nullable();
            $table->foreignId('assigned_staff_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->foreignId('branch_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'service_type', 'queue_entry_time']);
            $table->index(['queue_number', 'service_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('queue_entries');
    }
};