<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('antenatal_visits')) {
            return;
        }

        Schema::create('antenatal_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('antenatal_enrollment_id')->constrained('antenatal_enrollments')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('visit_date')->nullable();
            $table->unsignedInteger('visit_no')->nullable();

            // Maternal observations
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->unsignedSmallInteger('systolic')->nullable();
            $table->unsignedSmallInteger('diastolic')->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->decimal('temperature', 5, 2)->nullable();

            // Fetal assessment
            $table->decimal('fundal_height_cm', 6, 2)->nullable();
            $table->unsignedSmallInteger('fetal_heart_rate')->nullable();
            $table->string('presentation', 50)->nullable();
            $table->string('lie', 50)->nullable();
            $table->string('engagement', 50)->nullable();

            // Five-step wizard narrative
            $table->longText('complaint')->nullable();
            $table->longText('assessment')->nullable();
            $table->longText('plan')->nullable();

            $table->date('follow_up_date')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['antenatal_enrollment_id', 'visit_no']);
            $table->index(['patient_id', 'visit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antenatal_visits');
    }
};
