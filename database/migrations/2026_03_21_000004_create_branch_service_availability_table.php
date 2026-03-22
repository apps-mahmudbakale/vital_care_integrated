<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('branch_service_availability')) {
            Schema::create('branch_service_availability', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
                $table->string('service_type'); // 'drug', 'lab_test', 'radiology_test', 'procedure', 'consumable'
                $table->unsignedBigInteger('service_id');
                $table->boolean('is_available')->default(true);
                $table->decimal('branch_price', 15, 2)->nullable(); // Override global price
                $table->timestamps();
                
                $table->unique(['branch_id', 'service_type', 'service_id'], 'bsa_branch_service_unique');
                $table->index(['service_type', 'service_id']);
            });
        } else {
            // Table exists, just add the unique constraint if it doesn't exist
            Schema::table('branch_service_availability', function (Blueprint $table) {
                if (!Schema::hasColumn('branch_service_availability', 'branch_price')) {
                    $table->decimal('branch_price', 15, 2)->nullable()->after('is_available');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_service_availability');
    }
};
