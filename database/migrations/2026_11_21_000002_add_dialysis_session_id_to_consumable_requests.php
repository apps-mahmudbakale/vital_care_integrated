<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link an existing consumables request back to the dialysis session that
 * triggered it. Stock decrement and billing remain in the consumables module;
 * this column is only a reference so the session profile can show the request.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('consumable_requests', 'dialysis_session_id')) {
            return;
        }

        Schema::table('consumable_requests', function (Blueprint $table) {
            $table->foreignId('dialysis_session_id')
                ->nullable()
                ->after('procedure_order_id')
                ->constrained('dialysis_sessions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('consumable_requests', 'dialysis_session_id')) {
            return;
        }

        Schema::table('consumable_requests', function (Blueprint $table) {
            $table->dropForeign(['dialysis_session_id']);
            $table->dropColumn('dialysis_session_id');
        });
    }
};
