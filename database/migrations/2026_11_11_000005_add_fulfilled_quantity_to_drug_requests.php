<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drug_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('drug_requests', 'fulfilled_quantity')) {
                $table->integer('fulfilled_quantity')->default(0)->after('quantity');
            }
        });

        // Set fulfilled_quantity to quantity for existing 'packaged' requests (they were fully fulfilled)
        DB::table('drug_requests')
            ->where('status', 'packaged')
            ->where('quantity', '>', 0)
            ->update(['fulfilled_quantity' => DB::raw('quantity')]);
    }

    public function down(): void
    {
        Schema::table('drug_requests', function (Blueprint $table) {
            if (Schema::hasColumn('drug_requests', 'fulfilled_quantity')) {
                $table->dropColumn('fulfilled_quantity');
            }
        });
    }
};
