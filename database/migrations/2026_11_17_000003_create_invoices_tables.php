<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('invoices')) {
            Schema::create('invoices', function (Blueprint $table) {
                $table->id();
                $table->string('number', 40)->unique();
                $table->foreignId('patient_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('plan_id')->nullable()->constrained('hmo_plans')->nullOnDelete();
                $table->date('invoice_date');
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->string('status', 20)->default('draft');
                $table->decimal('total', 15, 2)->default(0);
                $table->text('notes')->nullable();
                $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['plan_id', 'status']);
                $table->index(['patient_id', 'status']);
            });
        }

        if (!Schema::hasTable('invoice_lines')) {
            Schema::create('invoice_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->foreignId('billing_id')->constrained('billings')->cascadeOnDelete();
                $table->decimal('amount', 15, 2)->default(0);
                $table->timestamps();
                $table->unique(['invoice_id', 'billing_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
    }
};
