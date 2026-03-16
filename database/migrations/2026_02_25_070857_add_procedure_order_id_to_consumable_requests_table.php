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
        Schema::table('consumable_requests', function (Blueprint $table) {
            $table->foreignId('procedure_order_id')->nullable()->constrained()->cascadeOnDelete()->after('check_in_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consumable_requests', function (Blueprint $table) {
            $table->dropForeign(['procedure_order_id']);
            $table->dropColumn('procedure_order_id');
        });
    }
};
