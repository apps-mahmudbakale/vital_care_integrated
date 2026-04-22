<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ris_orders', function (Blueprint $table) {
            $table->dropUnique(['study_instance_uid']);
        });
    }

    public function down(): void
    {
        Schema::table('ris_orders', function (Blueprint $table) {
            $table->unique('study_instance_uid');
        });
    }
};
