<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            $table->enum('service_type', [
                'consultation',
                'nursing',
                'billing',
                'laboratory',
                'pharmacy',
                'radiology',
                'consumables',
                'vaccination',
                'procedure',
                'pathology',
            ])->default('consultation')->change();
        });
    }

    public function down(): void
    {
        Schema::table('queue_entries', function (Blueprint $table) {
            $table->enum('service_type', [
                'consultation',
                'nursing',
                'billing',
                'laboratory',
                'pharmacy',
                'radiology',
                'consumables',
                'vaccination',
            ])->default('consultation')->change();
        });
    }
};
