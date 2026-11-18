<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sponsor_payments')) {
            Schema::create('sponsor_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_id')->constrained('hmo_plans')->cascadeOnDelete();
                $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->date('received_at');
                $table->decimal('amount', 15, 2)->default(0);
                $table->decimal('allocated_amount', 15, 2)->default(0);
                $table->boolean('is_capitation')->default(false);
                $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
                $table->foreignId('cashpoint_id')->nullable()->constrained('cash_points')->nullOnDelete();
                $table->string('reference', 120)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->timestamps();
                $table->index(['plan_id', 'received_at']);
            });
        }

        if (!Schema::hasTable('sponsor_payment_allocations')) {
            Schema::create('sponsor_payment_allocations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sponsor_payment_id')->constrained('sponsor_payments')->cascadeOnDelete();
                $table->foreignId('billing_id')->constrained('billings')->cascadeOnDelete();
                $table->decimal('amount', 15, 2)->default(0);
                $table->timestamps();
                $table->unique(['sponsor_payment_id', 'billing_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sponsor_payment_allocations');
        Schema::dropIfExists('sponsor_payments');
    }
};
