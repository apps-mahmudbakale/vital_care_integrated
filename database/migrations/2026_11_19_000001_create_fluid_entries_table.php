<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fluid_entries')) {
            return;
        }

        Schema::create('fluid_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_id')->constrained('admissions')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('recorded_at');
            $table->string('route', 20)->default('oral');
            $table->decimal('intake_ml', 8, 2)->default(0);
            $table->decimal('output_ml', 8, 2)->default(0);
            $table->decimal('urine_ml', 8, 2)->default(0);
            $table->decimal('vomit_ml', 8, 2)->default(0);
            $table->decimal('drain_ml', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['admission_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fluid_entries');
    }
};
