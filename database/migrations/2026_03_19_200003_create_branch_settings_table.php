<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('show_laboratory')->nullable();
            $table->boolean('show_pharmacy')->nullable();
            $table->boolean('show_radiology')->nullable();
            $table->boolean('show_billing')->nullable();
            $table->boolean('show_admission')->nullable();
            $table->boolean('show_appointments')->nullable();
            $table->string('clinic_type', 50)->nullable();
            $table->boolean('auto_checkin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_settings');
    }
};
