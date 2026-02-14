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
        Schema::table('hmo_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('hmo_plans', 'name')) {
                $table->string('name')->after('id');
            }
            if (!Schema::hasColumn('hmo_plans', 'hmo_id')) {
                $table->foreignId('hmo_id')->nullable()->after('name')->constrained('hmo_groups')->onDelete('cascade');
            } else {
                $table->unsignedBigInteger('hmo_id')->nullable()->change();
            }
        });

        Schema::table('patients', function (Blueprint $table) {
            if (!Schema::hasColumn('patients', 'hmo_plan_id')) {
                $table->foreignId('hmo_plan_id')->nullable()->after('hmo_id')->constrained('hmo_plans')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropForeign(['hmo_plan_id']);
            $table->dropColumn('hmo_plan_id');
        });

        Schema::table('hmo_plans', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};
