<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radiologist_category_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radiologist_profile_id')->constrained('radiologist_profiles')->cascadeOnDelete();
            $table->foreignId('radiology_category_id')->constrained('radiology_categories')->cascadeOnDelete();
            $table->decimal('rate_per_report', 12, 2);
            $table->timestamps();

            $table->unique(['radiologist_profile_id', 'radiology_category_id'], 'radiologist_category_rate_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radiologist_category_rates');
    }
};
