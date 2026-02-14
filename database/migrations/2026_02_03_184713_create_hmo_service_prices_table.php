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
        Schema::create('hmo_service_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hmo_plan_id')->constrained('hmo_plans')->onDelete('cascade');
            $table->morphs('service'); // service_id and service_type
            $table->decimal('price', 15, 2);
            $table->timestamps();

            $table->unique(['hmo_plan_id', 'service_id', 'service_type'], 'hmo_plan_service_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hmo_service_prices');
    }
};
