<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-branch defaults for the lab / radiology / pharmacy fulfilment
     * selectors in the antenatal visit wizard. Keys are composite
     * "branch:{id}" / "clinic:{id}" values so no new location table is needed.
     */
    public function up(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('branch_settings', 'antenatal_service_points')) {
                $table->json('antenatal_service_points')->nullable()->after('billing_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            if (Schema::hasColumn('branch_settings', 'antenatal_service_points')) {
                $table->dropColumn('antenatal_service_points');
            }
        });
    }
};
