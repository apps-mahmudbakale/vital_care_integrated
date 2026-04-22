<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ris_orders', function (Blueprint $table) {
            $table->string('external_patient_id')->nullable()->after('patient_id');
        });
    }

    public function down(): void
    {
        Schema::table('ris_orders', function (Blueprint $table) {
            $table->dropColumn('external_patient_id');
        });
    }
};
