<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // amount is integer today; co-pay math needs decimals
        Schema::table('billings', function (Blueprint $table) {
            $table->decimal('amount', 15, 2)->default(0)->change();
            $table->unsignedBigInteger('payer_id')->nullable()->change();
        });

        // boolean status (0/1) -> unpaid|partially_paid|paid|void
        Schema::table('billings', function (Blueprint $table) {
            $table->string('status', 20)->default('unpaid')->change();
        });
        DB::table('billings')->where('status', '1')->update(['status' => 'paid']);
        DB::table('billings')->where('status', '0')->update(['status' => 'unpaid']);

        Schema::table('billings', function (Blueprint $table) {
            if (!Schema::hasColumn('billings', 'plan_id')) {
                $table->foreignId('plan_id')->nullable()->after('payer_id')->constrained('hmo_plans')->nullOnDelete();
            }
            if (!Schema::hasColumn('billings', 'service_item_id')) {
                $table->unsignedBigInteger('service_item_id')->nullable()->after('service_id');
            }
            if (!Schema::hasColumn('billings', 'gross_amount')) {
                $table->decimal('gross_amount', 15, 2)->default(0)->after('amount');
            }
            if (!Schema::hasColumn('billings', 'covered_amount')) {
                $table->decimal('covered_amount', 15, 2)->default(0)->after('gross_amount');
            }
            if (!Schema::hasColumn('billings', 'payable_amount')) {
                $table->decimal('payable_amount', 15, 2)->default(0)->after('covered_amount');
            }
            if (!Schema::hasColumn('billings', 'co_pay_snapshot')) {
                $table->unsignedTinyInteger('co_pay_snapshot')->nullable()->after('payable_amount');
            }
            if (!Schema::hasColumn('billings', 'is_insurance_bill')) {
                $table->boolean('is_insurance_bill')->default(false)->after('co_pay_snapshot');
            }
            if (!Schema::hasColumn('billings', 'auth_code')) {
                $table->string('auth_code', 200)->nullable()->after('is_insurance_bill');
            }
            if (!Schema::hasColumn('billings', 'is_approved')) {
                $table->boolean('is_approved')->default(true)->after('auth_code');
            }
        });

        // pre-existing rows were full self-pay
        DB::table('billings')->update([
            'gross_amount' => DB::raw('amount'),
            'payable_amount' => DB::raw('amount'),
            'covered_amount' => 0,
            'co_pay_snapshot' => 100,
        ]);

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('paying_amount', 15, 2)->default(0)->change();
        });
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'paid_by')) {
                $table->string('paid_by', 20)->default('patient')->after('cashpoint_id');
            }
            if (!Schema::hasColumn('payments', 'plan_id')) {
                $table->foreignId('plan_id')->nullable()->after('paid_by')->constrained('hmo_plans')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('billings', function (Blueprint $table) {
            $table->dropForeign(['plan_id']);
        });
        Schema::table('billings', function (Blueprint $table) {
            $table->dropColumn([
                'plan_id', 'service_item_id', 'gross_amount', 'covered_amount',
                'payable_amount', 'co_pay_snapshot', 'is_insurance_bill', 'auth_code', 'is_approved',
            ]);
        });
        DB::table('billings')->where('status', 'paid')->update(['status' => '1']);
        DB::table('billings')->whereIn('status', ['unpaid', 'partially_paid'])->update(['status' => '0']);
        Schema::table('billings', function (Blueprint $table) {
            $table->boolean('status')->default(false)->change();
            $table->integer('amount')->default(0)->change();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['plan_id']);
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['paid_by', 'plan_id']);
            $table->integer('paying_amount')->default(0)->change();
        });
    }
};
