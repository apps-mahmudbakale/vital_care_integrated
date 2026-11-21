<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per covered service consumption against an antenatal episode.
     * Replaces the old bill-derived usage guess in AntenatalEnrollmentService.
     */
    public function up(): void
    {
        Schema::create('antenatal_package_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('antenatal_enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('antenatal_package_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('antenatal_visit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('billing_id')->nullable()->constrained('billings')->nullOnDelete();
            $table->string('service_type', 50);
            $table->unsignedBigInteger('service_id');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->index(
                ['antenatal_enrollment_id', 'antenatal_package_item_id'],
                'anc_usage_enrollment_item_index'
            );
            $table->index(['service_type', 'service_id'], 'anc_usage_service_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('antenatal_package_usages');
    }
};
