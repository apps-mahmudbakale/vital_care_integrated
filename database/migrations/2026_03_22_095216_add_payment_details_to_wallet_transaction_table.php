<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallet_transaction', function (Blueprint $table) {
            $table->unsignedBigInteger('cashpoint_id')->nullable()->after('transaction_id');
            $table->string('payment_method')->nullable()->after('cashpoint_id');
            $table->text('notes')->nullable()->after('payment_method');
            $table->unsignedBigInteger('recorded_by')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('wallet_transaction', function (Blueprint $table) {
            $table->dropColumn(['cashpoint_id', 'payment_method', 'notes', 'recorded_by']);
        });
    }
};
