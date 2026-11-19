<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dialysis_stations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->unsignedInteger('capacity')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['branch_id', 'active']);
        });

        Schema::create('dialysis_machines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('serial_no');
            $table->string('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index(['branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dialysis_machines');
        Schema::dropIfExists('dialysis_stations');
    }
};
