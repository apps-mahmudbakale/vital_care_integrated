<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            if (!Schema::hasColumn('check_ins', 'status')) {
                $table->string('status')->nullable()->default('active');
            }
            $table->timestamp('charted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropColumn(['charted_at']);
        });
    }
};
