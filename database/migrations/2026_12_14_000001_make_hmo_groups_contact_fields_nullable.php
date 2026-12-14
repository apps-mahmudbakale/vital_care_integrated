<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hmo_groups', function (Blueprint $table) {
            $table->string('phone')->nullable()->default(null)->change();
            $table->string('email')->nullable()->default(null)->change();
            $table->text('address')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('hmo_groups', function (Blueprint $table) {
            $table->string('phone')->nullable(false)->change();
            $table->string('email')->nullable(false)->change();
            $table->text('address')->nullable(false)->change();
        });
    }
};
