<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            if (!Schema::hasColumn('patients', 'member_no')) {
                $table->string('member_no', 70)->nullable()->after('hmo_plan_id');
            }
            if (!Schema::hasColumn('patients', 'plan_valid_from')) {
                $table->date('plan_valid_from')->nullable()->after('member_no');
            }
            if (!Schema::hasColumn('patients', 'plan_valid_to')) {
                $table->date('plan_valid_to')->nullable()->after('plan_valid_from');
            }
        });

        Schema::table('service_item_costs', function (Blueprint $table) {
            if (!Schema::hasColumn('service_item_costs', 'is_covered')) {
                $table->boolean('is_covered')->default(true)->after('capitated');
                $table->index(['plan_id', 'is_covered']);
            }
        });

        Schema::table('hmo_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('hmo_plans', 'code')) {
                $table->string('code', 50)->nullable()->unique()->after('name');
            }
            if (!Schema::hasColumn('hmo_plans', 'is_default')) {
                $table->boolean('is_default')->default(false)->after('is_insurance');
            }
            if (!Schema::hasColumn('hmo_plans', 'coverage_limit')) {
                $table->decimal('coverage_limit', 15, 2)->nullable()->after('is_default');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hmo_plans', function (Blueprint $table) {
            $table->dropColumn(['code', 'is_default', 'coverage_limit']);
        });

        Schema::table('service_item_costs', function (Blueprint $table) {
            $table->dropIndex(['plan_id', 'is_covered']);
            $table->dropColumn('is_covered');
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['member_no', 'plan_valid_from', 'plan_valid_to']);
        });
    }
};
