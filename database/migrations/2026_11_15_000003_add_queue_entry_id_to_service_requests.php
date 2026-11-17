<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['lab_requests', 'radiology_requests', 'consumable_requests', 'procedure_orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('queue_entry_id')->nullable()->after('id')
                    ->constrained('queue_entries')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['lab_requests', 'radiology_requests', 'consumable_requests', 'procedure_orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('queue_entry_id');
            });
        }
    }
};
