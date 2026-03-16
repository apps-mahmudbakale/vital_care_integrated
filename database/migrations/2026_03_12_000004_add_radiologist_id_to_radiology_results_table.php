<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiology_results', function (Blueprint $table) {
            $table->foreignId('radiologist_profile_id')->nullable()->after('user_id')->constrained()->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('radiology_results', function (Blueprint $table) {
            $table->dropForeign(['radiologist_profile_id']);
            $table->dropColumn('radiologist_profile_id');
        });
    }
};
