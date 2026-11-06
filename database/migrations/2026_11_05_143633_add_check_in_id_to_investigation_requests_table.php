<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('check_in_id')->nullable()->after('patient_id');
        });

        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('check_in_id')->nullable()->after('patient_id');
        });
    }

    public function down(): void
    {
        Schema::table('lab_requests', function (Blueprint $table) {
            $table->dropColumn('check_in_id');
        });

        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->dropColumn('check_in_id');
        });
    }
};
