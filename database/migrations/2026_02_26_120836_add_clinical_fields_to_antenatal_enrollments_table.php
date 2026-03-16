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
        Schema::table('antenatal_enrollments', function (Blueprint $table) {
            $table->date('lmp')->nullable()->after('bill_ref');
            $table->integer('gravida')->nullable()->after('lmp');
            $table->integer('parity')->nullable()->after('gravida');
            $table->string('current_pregnancy')->nullable()->after('parity');
            $table->integer('alive')->nullable()->after('current_pregnancy');
            $table->integer('miscarriage')->nullable()->after('alive');
            $table->text('indication')->nullable()->after('miscarriage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('antenatal_enrollments', function (Blueprint $table) {
            $table->dropColumn(['lmp', 'gravida', 'parity', 'current_pregnancy', 'alive', 'miscarriage', 'indication']);
        });
    }
};
