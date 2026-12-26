<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('lab_requests', 'cancellation_reason')) {
                $table->string('cancellation_reason', 500)->nullable()->after('status');
            }
        });

        Schema::table('radiology_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('radiology_requests', 'cancellation_reason')) {
                $table->string('cancellation_reason', 500)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->dropColumn('cancellation_reason');
        });
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->dropColumn('cancellation_reason');
        });
    }
};
