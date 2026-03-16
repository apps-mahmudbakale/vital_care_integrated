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
        Schema::table('procedure_orders', function (Blueprint $table) {
            $table->foreignId('check_in_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procedure_orders', function (Blueprint $table) {
            // Don't try to make it non-nullable if there are NULL values
            // Just leave it as is
        });
    }
};
