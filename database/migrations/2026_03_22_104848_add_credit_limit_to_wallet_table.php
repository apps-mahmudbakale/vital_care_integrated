<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallet', function (Blueprint $table) {
            $table->decimal('credit_limit', 12, 2)->default(0)->after('balance');
            $table->decimal('credit_used', 12, 2)->default(0)->after('credit_limit');
        });
    }

    public function down(): void
    {
        Schema::table('wallet', function (Blueprint $table) {
            $table->dropColumn(['credit_limit', 'credit_used']);
        });
    }
};
