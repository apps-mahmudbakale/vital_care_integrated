<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_item_costs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_item_id');
            $table->unsignedBigInteger('plan_id');
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('follow_up', 10, 2)->default(0);
            $table->decimal('theatre', 10, 2)->default(0);
            $table->decimal('anaesthesia', 10, 2)->default(0);
            $table->decimal('surgeon', 10, 2)->default(0);
            $table->decimal('other', 10, 2)->default(0);
            $table->tinyInteger('co_pay')->default(100);
            $table->tinyInteger('capitated')->default(0);
            $table->timestamps();

            $table->foreign('service_item_id')
                  ->references('id')->on('service_items')
                  ->onDelete('cascade');

            $table->foreign('plan_id')
                  ->references('id')->on('hmo_plans')
                  ->onDelete('cascade');

            $table->unique(['plan_id', 'service_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_item_costs');
    }
};
