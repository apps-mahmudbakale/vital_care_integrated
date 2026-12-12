<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wards', function (Blueprint $table) {
            $table->decimal('nursing_charge', 15, 2)->default(0)->after('description')
                ->comment('Daily nursing fee charged per night for any bed in this ward');
        });
    }

    public function down(): void
    {
        Schema::table('wards', function (Blueprint $table) {
            $table->dropColumn('nursing_charge');
        });
    }
};
