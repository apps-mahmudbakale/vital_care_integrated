<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dialysis_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('dialysis_sessions', 'session_no')) {
                $table->string('session_no')->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'schedule')) {
                $table->string('schedule')->default('morning')->after('scheduled_at');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'station_id')) {
                $table->foreignId('station_id')->nullable()
                    ->constrained('dialysis_stations')->nullOnDelete()->after('schedule');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'scheduled_start')) {
                $table->dateTime('scheduled_start')->nullable()->after('station_id');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'scheduled_end')) {
                $table->dateTime('scheduled_end')->nullable()->after('scheduled_start');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'machine_id')) {
                $table->foreignId('machine_id')->nullable()
                    ->constrained('dialysis_machines')->nullOnDelete()->after('scheduled_end');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'diabetic')) {
                $table->boolean('diabetic')->default(false)->after('machine_id');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'nephrologist_id')) {
                $table->foreignId('nephrologist_id')->nullable()
                    ->constrained('users')->nullOnDelete()->after('diabetic');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'outcome')) {
                $table->string('outcome')->nullable()->after('status');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'concluded_at')) {
                $table->timestamp('concluded_at')->nullable()->after('ended_at');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'concluded_by_id')) {
                $table->foreignId('concluded_by_id')->nullable()
                    ->constrained('users')->nullOnDelete()->after('concluded_at');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('concluded_by_id');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'cancelled_by_id')) {
                $table->foreignId('cancelled_by_id')->nullable()
                    ->constrained('users')->nullOnDelete()->after('cancelled_at');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'bill_ref')) {
                $table->string('bill_ref')->nullable()->unique()->after('amount_billed');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'presenting_complaint')) {
                $table->text('presenting_complaint')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'treatment_plan')) {
                $table->text('treatment_plan')->nullable()->after('presenting_complaint');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'created_by_id')) {
                $table->foreignId('created_by_id')->nullable()
                    ->constrained('users')->nullOnDelete()->after('user_id');
            }
            if (!Schema::hasColumn('dialysis_sessions', 'updated_by_id')) {
                $table->foreignId('updated_by_id')->nullable()
                    ->constrained('users')->nullOnDelete()->after('created_by_id');
            }
        });

        // Legacy sessions have no human-readable number; derive a stable one
        // from the primary key so the unique index can be satisfied.
        DB::table('dialysis_sessions')->orderBy('id')->each(function ($session) {
            DB::table('dialysis_sessions')->where('id', $session->id)->update([
                'session_no' => 'DLS-' . now()->format('Ymd') . '-' . str_pad((string) $session->id, 6, '0', STR_PAD_LEFT),
            ]);
        });

        Schema::table('dialysis_sessions', function (Blueprint $table) {
            // Keep the status index separate from branch_id: MySQL reuses the
            // leftmost composite index for the branch_id foreign key and then
            // refuses to drop it during rollback.
            $table->index('status', 'dialysis_sessions_status_index');
            $table->index('scheduled_at', 'dialysis_sessions_scheduled_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('dialysis_sessions', function (Blueprint $table) {
            foreach (['dialysis_sessions_status_index', 'dialysis_sessions_scheduled_at_index'] as $index) {
                if (Schema::hasIndex('dialysis_sessions', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        // Each dropForeign must be its own statement: Blueprint derives the
        // constraint name at execution time, so a missing one aborts the batch.
        foreach ([
            'station_id', 'machine_id', 'nephrologist_id',
            'concluded_by_id', 'cancelled_by_id', 'created_by_id', 'updated_by_id',
        ] as $column) {
            if (!Schema::hasColumn('dialysis_sessions', $column)) {
                continue;
            }

            try {
                Schema::table('dialysis_sessions', function (Blueprint $table) use ($column) {
                    $table->dropForeign([$column]);
                });
            } catch (\Throwable) {
                // SQLite and some installations have no named constraint.
            }
        }

        Schema::table('dialysis_sessions', function (Blueprint $table) {
            $table->dropColumn(collect([
                'session_no', 'schedule', 'station_id', 'scheduled_start', 'scheduled_end',
                'machine_id', 'diabetic', 'nephrologist_id', 'outcome', 'concluded_at',
                'concluded_by_id', 'cancelled_at', 'cancelled_by_id', 'bill_ref',
                'presenting_complaint', 'treatment_plan', 'created_by_id', 'updated_by_id',
            ])->filter(fn ($column) => Schema::hasColumn('dialysis_sessions', $column))->all());
        });
    }
};
