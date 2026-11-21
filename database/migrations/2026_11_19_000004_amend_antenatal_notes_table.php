<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antenatal_notes', function (Blueprint $table) {
            if (!Schema::hasColumn('antenatal_notes', 'antenatal_visit_id')) {
                $table->foreignId('antenatal_visit_id')
                    ->nullable()
                    ->after('antenatal_enrollment_id')
                    ->constrained('antenatal_visits')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('antenatal_notes', 'complaint')) {
                $table->longText('complaint')->nullable()->after('note');
            }
            if (!Schema::hasColumn('antenatal_notes', 'plan')) {
                $table->longText('plan')->nullable()->after('complaint');
            }
        });
    }

    public function down(): void
    {
        Schema::table('antenatal_notes', function (Blueprint $table) {
            if (Schema::hasColumn('antenatal_notes', 'antenatal_visit_id')) {
                $table->dropForeign(['antenatal_visit_id']);
            }

            $columns = array_values(array_filter([
                'antenatal_visit_id',
                'complaint',
                'plan',
            ], fn (string $column) => Schema::hasColumn('antenatal_notes', $column)));

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
