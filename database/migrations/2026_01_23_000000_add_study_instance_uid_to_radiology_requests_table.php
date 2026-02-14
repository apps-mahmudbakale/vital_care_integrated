<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->string('study_instance_uid')->nullable()->after('findings');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('radiology_requests', function (Blueprint $table) {
            $table->dropColumn('study_instance_uid');
        });
    }
};