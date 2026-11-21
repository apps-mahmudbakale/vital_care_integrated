<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laravel redeclares the full enum on both MySQL and SQLite (where
        // enums are stored as CHECK constraints).
        Schema::table('service_items', function (Blueprint $table) {
            $table->enum('category', [
                'lab', 'pharmacy', 'radiology', 'procedures', 'consumables',
                'bed', 'consultation', 'antenatal', 'dialysis', 'vaccination',
                'dental', 'ophthalmology', 'packages', 'medicalreport',
            ])->change();
        });
    }

    public function down(): void
    {
        Schema::table('service_items', function (Blueprint $table) {
            $table->enum('category', [
                'lab', 'pharmacy', 'radiology', 'procedures', 'consumables',
                'bed', 'consultation', 'antenatal', 'dialysis', 'vaccination',
                'dental', 'ophthalmology', 'packages',
            ])->change();
        });
    }
};
