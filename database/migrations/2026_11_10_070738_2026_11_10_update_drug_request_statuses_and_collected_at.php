<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('drug_requests', function (Blueprint $table) {
            // Add collected_at timestamp - when medication was collected by patient
            if (!Schema::hasColumn('drug_requests', 'collected_at')) {
                $table->timestamp('collected_at')->nullable()->after('status');
            }
        });

        // Migrate existing 'dispensed' status to 'packaged'
        DB::table('drug_requests')->where('status', 'dispensed')->update([
            'status' => 'packaged',
            'collected_at' => null,
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drug_requests', function (Blueprint $table) {
            // Remove collected_at column if it exists
            if (Schema::hasColumn('drug_requests', 'collected_at')) {
                $table->dropColumn('collected_at');
            }
        });

        // Re-migrate 'packaged' back to 'dispensed' if needed
        DB::table('drug_requests')->where('status', 'packaged')->update([
            'status' => 'dispensed',
        ]);
    }
};
