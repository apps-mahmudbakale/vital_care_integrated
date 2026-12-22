<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ophthalmology_records', function (Blueprint $table) {
            // Visual acuity extras (pinhole / with-glasses / disabilities)
            $table->string('va_pinhole_od')->nullable()->after('va_ou');
            $table->string('va_pinhole_os')->nullable()->after('va_pinhole_od');
            $table->string('va_glasses_od')->nullable()->after('va_pinhole_os');
            $table->string('va_glasses_os')->nullable()->after('va_glasses_od');
            $table->string('va_disabilities')->nullable()->after('va_glasses_os');
            $table->text('va_comment')->nullable()->after('va_disabilities');

            // Full refraction sheet (Opthalcare-style): symptoms, history,
            // external exam, VA tests, glasses, auto-refraction, retinoscopy,
            // subjective refraction — stored as structured JSON.
            $table->json('refraction_data')->nullable()->after('va_comment');
        });
    }

    public function down(): void
    {
        Schema::table('ophthalmology_records', function (Blueprint $table) {
            $table->dropColumn([
                'va_pinhole_od', 'va_pinhole_os',
                'va_glasses_od', 'va_glasses_os',
                'va_disabilities', 'va_comment',
                'refraction_data',
            ]);
        });
    }
};
