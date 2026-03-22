<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'patients',
        'admissions',
        'check_ins',
        'appointments',
        'lab_requests',
        'radiology_requests',
        'drug_requests',
        'consumable_requests',
        'dialysis_sessions',
        'procedure_orders',
        'antenatal_enrollments',
        'billings',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                // SQLite doesn't support dropping foreign keys by name, so we skip this for SQLite
                if (config('database.default') !== 'sqlite') {
                    // Drop the existing FK (named {table}_branch_id_foreign)
                    $table->dropForeign("{$tableName}_branch_id_foreign");
                }
                // Make NOT NULL
                $table->unsignedBigInteger('branch_id')->nullable(false)->change();
                // Re-add FK with RESTRICT (no SET NULL)
                if (config('database.default') !== 'sqlite') {
                    $table->foreign('branch_id')->references('id')->on('branches')->onDelete('restrict');
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (config('database.default') !== 'sqlite') {
                    $table->dropForeign("{$tableName}_branch_id_foreign");
                }
                $table->unsignedBigInteger('branch_id')->nullable()->change();
                if (config('database.default') !== 'sqlite') {
                    $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
                }
            });
        }
    }
};
