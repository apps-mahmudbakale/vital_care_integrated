<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow patient profiles to be soft-deleted without losing medical or
     * billing history that still points at the patient record.
     */
    public function up(): void
    {
        if (Schema::hasTable('patients') && ! Schema::hasColumn('patients', 'deleted_at')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('patients') && Schema::hasColumn('patients', 'deleted_at')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
