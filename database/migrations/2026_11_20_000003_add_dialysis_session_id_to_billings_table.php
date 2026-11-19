<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasColumn('billings', 'dialysis_session_id')) {
                $table->foreignId('dialysis_session_id')->nullable()
                    ->constrained('dialysis_sessions')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasColumn('billings', 'dialysis_session_id')) {
                return;
            }

            try {
                $table->dropForeign(['dialysis_session_id']);
            } catch (\Throwable) {
                // SQLite may not expose the constraint name.
            }
            $table->dropColumn('dialysis_session_id');
        });
    }
};
