<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ophthalmology_records', function (Blueprint $table) {
            $table->foreignId('check_in_id')->nullable()->after('user_id')
                ->constrained('check_ins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ophthalmology_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('check_in_id');
        });
    }
};
