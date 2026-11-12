<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add nullable FKs to drugs for Form, UOM and Manufacturer configuration
        Schema::table('drugs', function (Blueprint $table) {
            if (!Schema::hasColumn('drugs', 'drug_form_id')) {
                $table->foreignId('drug_form_id')->nullable()->after('drug_category_id')->constrained('drug_forms')->nullOnDelete();
            }
            if (!Schema::hasColumn('drugs', 'drug_uom_id')) {
                $table->foreignId('drug_uom_id')->nullable()->after('drug_form_id')->constrained('drug_uoms')->nullOnDelete();
            }
            if (!Schema::hasColumn('drugs', 'manufacturer_id')) {
                $table->foreignId('manufacturer_id')->nullable()->after('drug_uom_id')->constrained('drug_manufacturers')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('drugs', function (Blueprint $table) {
            if (Schema::hasColumn('drugs', 'drug_form_id')) {
                $table->dropForeign(['drug_form_id']);
                $table->dropColumn('drug_form_id');
            }
            if (Schema::hasColumn('drugs', 'drug_uom_id')) {
                $table->dropForeign(['drug_uom_id']);
                $table->dropColumn('drug_uom_id');
            }
            if (Schema::hasColumn('drugs', 'manufacturer_id')) {
                $table->dropForeign(['manufacturer_id']);
                $table->dropColumn('manufacturer_id');
            }
        });
    }
};
