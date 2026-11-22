<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a value type to the shared lab parameter library and allow long
     * text results to be stored without hitting the old string(255) limit.
     */
    public function up(): void
    {
        if (Schema::hasTable('lab_parameters') && ! Schema::hasColumn('lab_parameters', 'data_type')) {
            Schema::table('lab_parameters', function (Blueprint $table) {
                $table->string('data_type')->default('text')->after('name');
            });
        }

        if (Schema::hasTable('lab_result_items') && Schema::hasColumn('lab_result_items', 'value')) {
            Schema::table('lab_result_items', function (Blueprint $table) {
                $table->text('value')->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lab_parameters') && Schema::hasColumn('lab_parameters', 'data_type')) {
            Schema::table('lab_parameters', function (Blueprint $table) {
                $table->dropColumn('data_type');
            });
        }

        if (Schema::hasTable('lab_result_items') && Schema::hasColumn('lab_result_items', 'value')) {
            Schema::table('lab_result_items', function (Blueprint $table) {
                $table->string('value', 255)->change();
            });
        }
    }
};
