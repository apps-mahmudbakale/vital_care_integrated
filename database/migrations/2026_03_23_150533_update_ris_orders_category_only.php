<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ris_orders', function (Blueprint $table) {
            // Add category direct reference
            $table->foreignId('radiology_category_id')->nullable()->after('branch_id')->constrained();
            // Make test optional — standalone RIS only needs the modality (category)
            $table->foreignId('radiology_test_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('ris_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('radiology_category_id');
            $table->foreignId('radiology_test_id')->nullable(false)->change();
        });
    }
};
