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
        Schema::create('antenatal_package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('antenatal_package_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('itemable_id');
            $table->string('itemable_type');
            $table->integer('limit')->nullable()->comment('Null means unlimited');
            $table->timestamps();

            $table->index(['itemable_id', 'itemable_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('antenatal_package_items');
    }
};
