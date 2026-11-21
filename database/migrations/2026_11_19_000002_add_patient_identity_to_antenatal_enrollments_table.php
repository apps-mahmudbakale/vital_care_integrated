<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('antenatal_enrollments', function (Blueprint $table) {
            if (!Schema::hasColumn('antenatal_enrollments', 'patient_id')) {
                $table->foreignId('patient_id')->nullable()->after('user_id')->constrained('patients')->nullOnDelete();
            }
            if (!Schema::hasColumn('antenatal_enrollments', 'created_by_id')) {
                $table->foreignId('created_by_id')->nullable()->after('patient_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('antenatal_enrollments', 'completed_by_id')) {
                $table->foreignId('completed_by_id')->nullable()->after('created_by_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('antenatal_enrollments', 'enrollment_no')) {
                $table->string('enrollment_no', 40)->nullable()->unique()->after('id');
            }
        });

        $this->backfillPatientIds();
        $this->backfillEnrollmentNumbers();
    }

    public function down(): void
    {
        Schema::table('antenatal_enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('antenatal_enrollments', 'patient_id')) {
                $table->dropForeign(['patient_id']);
            }
            if (Schema::hasColumn('antenatal_enrollments', 'created_by_id')) {
                $table->dropForeign(['created_by_id']);
            }
            if (Schema::hasColumn('antenatal_enrollments', 'completed_by_id')) {
                $table->dropForeign(['completed_by_id']);
            }

            $columns = array_values(array_filter([
                'enrollment_no',
                'patient_id',
                'created_by_id',
                'completed_by_id',
            ], fn (string $column) => Schema::hasColumn('antenatal_enrollments', $column)));

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }

    /**
     * Legacy rows stored a Patient id in `user_id`. Resolve the real patient
     * record, preferring a direct patients.id match and falling back to
     * patients.user_id. Unresolvable rows are logged and left null.
     */
    private function backfillPatientIds(): void
    {
        DB::table('antenatal_enrollments')
            ->select('id', 'user_id')
            ->whereNull('patient_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $patient = DB::table('patients')->where('id', $row->user_id)->first();
                    $matchedBy = 'patients.id';

                    if (!$patient) {
                        $patient = DB::table('patients')->where('user_id', $row->user_id)->first();
                        $matchedBy = 'patients.user_id';
                    }

                    if (!$patient) {
                        Log::warning('Antenatal enrollment backfill: no patient matched legacy user_id.', [
                            'enrollment_id' => $row->id,
                            'legacy_user_id' => $row->user_id,
                        ]);
                        continue;
                    }

                    DB::table('antenatal_enrollments')
                        ->where('id', $row->id)
                        ->update(['patient_id' => $patient->id]);

                    if ($matchedBy === 'patients.user_id') {
                        Log::info('Antenatal enrollment backfill: matched via patients.user_id.', [
                            'enrollment_id' => $row->id,
                            'legacy_user_id' => $row->user_id,
                            'patient_id' => $patient->id,
                        ]);
                    }
                }
            });
    }

    /** Give legacy rows a stable, human-readable reference. */
    private function backfillEnrollmentNumbers(): void
    {
        DB::table('antenatal_enrollments')
            ->select('id', 'enrollment_no')
            ->whereNull('enrollment_no')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('antenatal_enrollments')
                        ->where('id', $row->id)
                        ->update([
                            'enrollment_no' => 'ANC-' . str_pad((string) $row->id, 8, '0', STR_PAD_LEFT),
                        ]);
                }
            });
    }
};
