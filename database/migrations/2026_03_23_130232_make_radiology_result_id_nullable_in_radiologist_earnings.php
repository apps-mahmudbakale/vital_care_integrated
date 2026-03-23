<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiologist_earnings', function (Blueprint $table) {
            $table->foreignId('radiology_result_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('radiologist_earnings', function (Blueprint $table) {
            $table->foreignId('radiology_result_id')->nullable(false)->change();
        });
    }
};
