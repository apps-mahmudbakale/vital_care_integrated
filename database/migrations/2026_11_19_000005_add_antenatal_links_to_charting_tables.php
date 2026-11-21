<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables that can carry an antenatal episode/visit link. */
    private const LINKS = [
        'diagnoses'          => ['antenatal_enrollment_id', 'antenatal_visit_id'],
        'lab_requests'       => ['antenatal_enrollment_id', 'antenatal_visit_id'],
        'radiology_requests' => ['antenatal_enrollment_id', 'antenatal_visit_id'],
        'drug_requests'      => ['antenatal_enrollment_id', 'antenatal_visit_id'],
        'vital_readings'     => ['antenatal_enrollment_id', 'antenatal_visit_id'],
    ];

    public function up(): void
    {
        foreach (self::LINKS as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns) {
                foreach ($columns as $column) {
                    if (Schema::hasColumn($tableName, $column)) {
                        continue;
                    }

                    $reference = $column === 'antenatal_visit_id'
                        ? 'antenatal_visits'
                        : 'antenatal_enrollments';

                    $table->foreignId($column)
                        ->nullable()
                        ->constrained($reference)
                        ->nullOnDelete();
                }

                $indexName = $tableName . '_antenatal_link_index';

                if (in_array('antenatal_visit_id', $columns, true) && !Schema::hasIndex($tableName, $indexName)) {
                    $table->index(
                        ['antenatal_enrollment_id', 'antenatal_visit_id'],
                        $indexName
                    );
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::LINKS as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns) {
                foreach ($columns as $column) {
                    if (Schema::hasColumn($tableName, $column)) {
                        $table->dropForeign([$column]);
                    }
                }

                $indexName = $tableName . '_antenatal_link_index';

                if (Schema::hasIndex($tableName, $indexName)) {
                    $table->dropIndex($indexName);
                }

                $existing = array_values(array_filter(
                    $columns,
                    fn (string $column) => Schema::hasColumn($tableName, $column)
                ));

                if ($existing) {
                    $table->dropColumn($existing);
                }
            });
        }
    }
};
