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
        Schema::create('procedure_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('procedure_order_id')->constrained()->cascadeOnDelete();
            $table->string('signed_by');
            $table->string('relationship');
            $table->string('signature_path')->nullable();
            $table->dateTime('signed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('procedure_consents');
    }
};
