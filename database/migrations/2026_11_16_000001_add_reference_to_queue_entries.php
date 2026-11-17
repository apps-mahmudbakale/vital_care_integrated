<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            // Billing reference shared by the requests served by this line
            $table->string('reference')->nullable()->after('notes');
            $table->index(['service_type', 'reference']);
        });

        // drug_requests.queue_entry_id predates the service-request links
        if (!Schema::hasColumn('drug_requests', 'queue_entry_id')) {
            Schema::table('drug_requests', function (Blueprint $table) {
                $table->foreignId('queue_entry_id')->nullable()->after('id')
                    ->constrained('queue_entries')->nullOnDelete();
            });
        }

        foreach (['lab_requests', 'radiology_requests', 'consumable_requests', 'drug_requests'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->index('queue_entry_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['lab_requests', 'radiology_requests', 'consumable_requests', 'drug_requests'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropIndex(['queue_entry_id']);
            });
        }

        Schema::table('queue_entries', function (Blueprint $table) {
            $table->dropIndex(['service_type', 'reference']);
            $table->dropColumn('reference');
        });
    }
};
