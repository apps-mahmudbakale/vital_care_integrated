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
        Schema::table('vital_readings', function (Blueprint $table) {
            $table->foreignId('check_in_id')->nullable()->constrained()->onDelete('cascade')->after('patient_id');
            $table->index(['patient_id', 'check_in_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vital_readings', function (Blueprint $table) {
            $table->dropIndex(['patient_id', 'check_in_id']);
            $table->dropConstrainedForeignId('check_in_id');
        });
    }
};
