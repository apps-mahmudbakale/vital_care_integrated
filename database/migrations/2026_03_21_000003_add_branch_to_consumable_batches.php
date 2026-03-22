<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumable_batches', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete()->after('store_id');
        });
    }

    public function down(): void
    {
        Schema::table('consumable_batches', function (Blueprint $table) {
            $table->dropForeignKey(['branch_id']);
            $table->dropColumn('branch_id');
        });
    }
};
