<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables that gain created_by_id / updated_by_id audit columns. */
    private const AUDIT_TABLES = [
        'antenatal_enrollments',
        'antenatal_visits',
        'antenatal_notes',
        'antenatal_packages',
        'antenatal_package_items',
        'antenatal_package_usages',
    ];

    public function up(): void
    {
        // Enrolments already track their creator; visits and notes already use
        // user_id as the author. Fill the remaining gaps without dropping those.
        foreach (self::AUDIT_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'created_by_id')) {
                    $table->foreignId('created_by_id')->nullable()
                        ->constrained('users')->nullOnDelete();
                }

                if (!Schema::hasColumn($tableName, 'updated_by_id')) {
                    $table->foreignId('updated_by_id')->nullable()
                        ->constrained('users')->nullOnDelete();
                }
            });
        }

        // Remember the fulfilment choices shown in the wizard, including the
        // branch defaults configured in Antenatal Settings.
        Schema::table('antenatal_visits', function (Blueprint $table) {
            if (!Schema::hasColumn('antenatal_visits', 'fulfilment_locations')) {
                $table->json('fulfilment_locations')->nullable()->after('follow_up_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('antenatal_visits', function (Blueprint $table) {
            if (Schema::hasColumn('antenatal_visits', 'fulfilment_locations')) {
                $table->dropColumn('fulfilment_locations');
            }
        });

        foreach (self::AUDIT_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                foreach (['created_by_id', 'updated_by_id'] as $column) {
                    if (!Schema::hasColumn($tableName, $column)) {
                        continue;
                    }

                    try {
                        $table->dropForeign([$column]);
                    } catch (\Throwable) {
                        // SQLite and some existing installations may not have a
                        // named foreign key to drop; dropColumn handles the rest.
                    }
                }

                $table->dropColumn(
                    collect(['created_by_id', 'updated_by_id'])
                        ->filter(fn ($column) => Schema::hasColumn($tableName, $column))
                        ->all()
                );
            });
        }
    }
};
