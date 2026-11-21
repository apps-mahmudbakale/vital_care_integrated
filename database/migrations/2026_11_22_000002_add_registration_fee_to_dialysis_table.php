<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional once-off registration fee for a dialysis service type. It never
 * blocks care and is configuration only — the per-session charge continues to
 * come from the tariff via BillingService.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('dialysis', 'registration_fee')) {
            Schema::table('dialysis', function (Blueprint $table) {
                $table->decimal('registration_fee', 10, 2)->default(0)->after('price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('dialysis', 'registration_fee')) {
            Schema::table('dialysis', function (Blueprint $table) {
                $table->dropColumn('registration_fee');
            });
        }
    }
};
