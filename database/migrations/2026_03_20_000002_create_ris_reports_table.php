<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ris_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ris_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('radiologist_profile_id')->constrained();
            $table->foreignId('patient_id')->nullable()->constrained();
            $table->foreignId('submitted_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');

            $table->longText('findings');
            $table->boolean('is_approved')->default(false);
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ris_reports');
    }
};
