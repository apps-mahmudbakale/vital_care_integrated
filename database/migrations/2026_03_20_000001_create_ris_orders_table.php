<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ris_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_ref', 12)->unique();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('radiology_test_id')->constrained();
            $table->foreignId('radiologist_profile_id')->nullable()->constrained();
            $table->foreignId('patient_id')->nullable()->constrained();
            $table->foreignId('created_by')->constrained('users');

            // Subject demographics (always preserved)
            $table->string('subject_name');
            $table->date('subject_dob')->nullable();
            $table->string('subject_sex', 10)->nullable();
            $table->string('subject_phone', 20)->nullable();

            // Order details
            $table->enum('priority', ['Routine', 'Urgent', 'STAT'])->default('Routine');
            $table->enum('status', ['Pending', 'Assigned', 'Reported', 'Completed'])->default('Pending');
            $table->string('referring_clinician')->nullable();
            $table->string('referring_facility')->nullable();
            $table->text('clinical_indication')->nullable();
            $table->string('study_instance_uid')->nullable()->unique();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ris_orders');
    }
};
