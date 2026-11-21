<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The original migration used `constrained()` on `dialysis_id`, which resolves
 * to the orphaned `dialyses` table rather than the real `dialysis` catalog
 * used by the Dialysis model. Point the foreign key at the correct table.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->pointTo('dialysis');
    }

    public function down(): void
    {
        $this->pointTo('dialyses');
    }

    private function pointTo(string $table): void
    {
        Schema::table('dialysis_sessions', function (Blueprint $blueprint) {
            $blueprint->dropForeign(['dialysis_id']);
        });

        Schema::table('dialysis_sessions', function (Blueprint $blueprint) use ($table) {
            $blueprint->foreign('dialysis_id')
                ->references('id')
                ->on($table)
                ->cascadeOnDelete();
        });
    }
};
