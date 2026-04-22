<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_items', function (Blueprint $table) {
            // Drop the unique constraint so multiple null-serviceable rows are allowed
            $table->dropUnique(['serviceable_type', 'serviceable_id']);

            // Make columns nullable for standalone service items
            $table->string('serviceable_type')->nullable()->change();
            $table->unsignedBigInteger('serviceable_id')->nullable()->change();

            // Re-add unique only for non-null pairs (handled at app level via firstOrCreate)
        });
    }

    public function down(): void
    {
        Schema::table('service_items', function (Blueprint $table) {
            $table->string('serviceable_type')->nullable(false)->change();
            $table->unsignedBigInteger('serviceable_id')->nullable(false)->change();
            $table->unique(['serviceable_type', 'serviceable_id']);
        });
    }
};
