<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL requires re-declaring the full enum to add values.
        // SQLite stores enums as strings and does not support MODIFY COLUMN.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE service_items MODIFY COLUMN category ENUM(
                'lab','pharmacy','radiology','procedures','consumables','bed',
                'consultation','antenatal','dialysis','vaccination',
                'dental','ophthalmology','packages'
            ) NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE service_items MODIFY COLUMN category ENUM(
                'lab','pharmacy','radiology','procedures','consumables','bed',
                'consultation','antenatal','dialysis','vaccination'
            ) NOT NULL");
        }
    }
};
