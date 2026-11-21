<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Q5: remove the orphan `dialyses` (plural) catalog table.
 *
 * `dialysis_sessions.dialysis_id` originally pointed here by Laravel's plural
 * convention; migration 2026_11_20_000006 repointed it to the real `dialysis`
 * table. This migration is defensive: on a database where that fix was not
 * applied, any FK still referencing the legacy table is dropped by its exact
 * name before the table is removed. down() restores the original empty table
 * only — re-pointing the FK is the job of the earlier migration's down().
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('dialyses')) {
            return;
        }

        if (DB::getDriverName() !== 'sqlite') {
            $foreignKeys = DB::select(
                "SELECT CONSTRAINT_NAME, TABLE_NAME
                   FROM information_schema.KEY_COLUMN_USAGE
                  WHERE TABLE_SCHEMA = DATABASE()
                    AND REFERENCED_TABLE_NAME = 'dialyses'"
            );

            foreach ($foreignKeys as $foreignKey) {
                $table = $this->quoteIdentifier($foreignKey->TABLE_NAME);
                $constraint = $this->quoteIdentifier($foreignKey->CONSTRAINT_NAME);
                DB::statement("ALTER TABLE {$table} DROP FOREIGN KEY {$constraint}");
            }
        }

        Schema::drop('dialyses');
    }

    public function down(): void
    {
        if (Schema::hasTable('dialyses')) {
            return;
        }

        Schema::create('dialyses', function ($table) {
            $table->id();
            $table->string('name');
            $table->decimal('price', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    private function quoteIdentifier(string $value): string
    {
        return '`' . str_replace('`', '``', $value) . '`';
    }
};
