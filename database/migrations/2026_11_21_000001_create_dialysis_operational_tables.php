<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 operational records for a dialysis session.
 *
 * Every table is session-scoped and branch-aware so a lookup can never cross
 * a session or branch boundary. Consumables keep their own stock/billing
 * workflow; this table only records the linkage back to the session.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dialysis_checklist_items')) {
            Schema::create('dialysis_checklist_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_session_id')->constrained('dialysis_sessions')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('description');
                $table->boolean('is_done')->default(false);
                $table->foreignId('done_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('done_at')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dialysis_tasks')) {
            Schema::create('dialysis_tasks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_session_id')->constrained('dialysis_sessions')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->text('description');
                $table->timestamp('due_at')->nullable();
                $table->string('status')->default('pending'); // pending, completed, cancelled
                $table->foreignId('processed_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dialysis_fluid_entries')) {
            Schema::create('dialysis_fluid_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_session_id')->constrained('dialysis_sessions')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('route', 20)->default('iv');
                $table->decimal('volume', 10, 2)->default(0);
                $table->timestamp('administered_at');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dialysis_consumable_uses')) {
            Schema::create('dialysis_consumable_uses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_session_id')->constrained('dialysis_sessions')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('consumable_request_id')->nullable()->constrained('consumable_requests')->nullOnDelete();
                $table->string('item');
                $table->unsignedInteger('quantity')->default(1);
                $table->string('status')->default('requested'); // requested, dispensed, cancelled
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dialysis_consents')) {
            Schema::create('dialysis_consents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('dialysis_session_id')->constrained('dialysis_sessions')->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->text('statement');
                $table->string('signed_by');
                $table->string('relationship');
                $table->string('signature_path')->nullable();
                $table->timestamp('signed_at')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dialysis_consents');
        Schema::dropIfExists('dialysis_consumable_uses');
        Schema::dropIfExists('dialysis_fluid_entries');
        Schema::dropIfExists('dialysis_tasks');
        Schema::dropIfExists('dialysis_checklist_items');
    }
};
