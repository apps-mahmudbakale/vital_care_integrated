<?php

namespace App\Modules\DataMigration\Services;

use App\Models\Patient;
use App\Models\User;
use App\Modules\DataMigration\Models\MigrationBatch;
use App\Modules\DataMigration\Models\MigrationPatientMapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientMigrator
{
    public function __construct(
        private SourceInspector $source,
        private PatientMatchingService $matcher,
    ) {}

    /**
     * Migrate main_patient rows. Idempotent: already-mapped source ids are skipped.
     */
    public function run(array $options = []): MigrationBatch
    {
        MigrationSchema::ensure();

        $batch = MigrationBatch::create([
            'module' => 'patients',
            'status' => 'running',
            'started_at' => now(),
            'options' => $options,
        ]);

        $dryRun = (bool) ($options['dry_run'] ?? false);
        $limit = isset($options['limit']) ? (int) $options['limit'] : null;
        $chunk = (int) ($options['chunk'] ?? 500);
        $sourceSystem = 'fmc_kumo';

        $religions = DB::connection('fmc_target')->table('religions')->pluck('id', 'name');
        $branches = DB::connection('fmc_target')->table('branches')->pluck('id', 'name');
        $defaultBranch = $branches->first() ?? 1;

        // Reference lookups from the source DB.
        $srcReligions = $this->source->pluck('main_religion', 'name');
        $srcStates = $this->source->pluck('main_state', 'name');
        $srcLgas = $this->source->pluck('main_lga', 'name', 'id');
        $srcBranches = $this->source->pluck('main_branch', 'name');

        $stats = ['total' => 0, 'success' => 0, 'skipped' => 0, 'failed' => 0, 'review' => 0];
        $lastId = $options['after_id'] ?? null;

        $this->source->chunk('main_patient', 'id', $chunk, $lastId, function ($row) use (
            &$stats, $batch, $dryRun, $limit, $sourceSystem, $religions, $srcReligions,
            $srcStates, $srcLgas, $srcBranches, $defaultBranch
        ) {
            if ($limit !== null && $stats['total'] >= $limit) {
                return;
            }
            $stats['total']++;

            try {
                $result = $this->processRow($row, $sourceSystem, $batch->id, $dryRun, [
                    'religions' => $religions,
                    'srcReligions' => $srcReligions,
                    'srcStates' => $srcStates,
                    'srcLgas' => $srcLgas,
                    'srcBranches' => $srcBranches,
                    'defaultBranch' => $defaultBranch,
                ]);

                match ($result['status']) {
                    'created', 'matched' => $stats['success']++,
                    'review' => $stats['review']++,
                    default => $stats['skipped']++,
                };
            } catch (\Throwable $e) {
                $stats['failed']++;
                if (! $dryRun) {
                    DB::connection('fmc_target')->table('migration_errors')->insert([
                        'batch_id' => $batch->id,
                        'module' => 'patients',
                        'source_table' => 'main_patient',
                        'source_record_id' => $row->id,
                        'message' => $e->getMessage(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        $batch->update([
            'status' => 'completed',
            'finished_at' => now(),
            'total_records' => $stats['total'],
            'successful_records' => $stats['success'],
            'skipped_records' => $stats['skipped'] + $stats['review'],
            'failed_records' => $stats['failed'],
            'processed_records' => $stats['total'],
        ]);

        return $batch;
    }

    private function processRow(object $row, string $sourceSystem, ?int $batchId, bool $dryRun, array $ctx): array
    {
        $sourceId = (int) $row->id;

        // Idempotency: skip already-mapped patients.
        $existing = MigrationPatientMapping::where('source_system', $sourceSystem)
            ->where('source_patient_id', $sourceId)->first();
        if ($existing) {
            return ['status' => 'skipped'];
        }

        // Also skip if the exact target patient was already migrated under another source id.
        $phone = $this->primaryPhone($sourceId);
        $match = $this->matcher->match((array) $row, $phone);

        if ($match['confidence'] === 'low' || ($match['patient_id'] === null && $match['method'] === 'hospital_no_conflict')) {
            if (! $dryRun) {
                MigrationPatientMapping::create([
                    'source_system' => $sourceSystem,
                    'source_patient_id' => $sourceId,
                    'source_patient_number' => $row->folder_number ?: $row->system_id,
                    'match_method' => $match['method'],
                    'match_confidence' => $match['confidence'],
                    'status' => 'review',
                    'batch_id' => $batchId,
                ]);
            }

            return ['status' => 'review'];
        }

        if ($match['patient_id'] !== null) {
            if (! $dryRun) {
                MigrationPatientMapping::create([
                    'source_system' => $sourceSystem,
                    'source_patient_id' => $sourceId,
                    'source_patient_number' => $row->folder_number ?: $row->system_id,
                    'target_patient_id' => $match['patient_id'],
                    'target_patient_number' => Patient::on('fmc_target')->find($match['patient_id'])?->hospital_no,
                    'match_method' => $match['method'],
                    'match_confidence' => $match['confidence'],
                    'status' => 'matched',
                    'batch_id' => $batchId,
                ]);
            }

            return ['status' => 'matched', 'target_id' => $match['patient_id']];
        }

        // No match — create a new patient + user account.
        if ($dryRun) {
            return ['status' => 'created'];
        }

        $attributes = $this->mapAttributes($row, $phone, $ctx);

        $user = new User;
        $user->setConnection('fmc_target');
        $user->fill([
            'firstname' => $attributes['firstname'],
            'lastname' => $attributes['lastname'],
            'phone' => $phone,
            'email' => $this->uniqueEmail($row),
            'password' => bcrypt(Str::random(16)),
            'preferred_branch_id' => $ctx['defaultBranch'],
        ]);
        if (isset($row->date_registered)) {
            $user->created_at = $row->date_registered;
            $user->updated_at = $row->date_registered;
        }
        $user->save();

        $patient = new Patient;
        $patient->setConnection('fmc_target');
        $patient->fill($attributes);
        $patient->user_id = $user->id;
        if (isset($row->date_registered)) {
            $patient->created_at = $row->date_registered;
            $patient->updated_at = $row->date_registered;
        }
        $patient->save();

        MigrationPatientMapping::create([
            'source_system' => $sourceSystem,
            'source_patient_id' => $sourceId,
            'source_patient_number' => $row->folder_number ?: $row->system_id,
            'target_patient_id' => $patient->id,
            'target_patient_number' => $patient->hospital_no,
            'match_method' => 'created',
            'match_confidence' => 'high',
            'status' => 'created',
            'batch_id' => $batchId,
        ]);

        return ['status' => 'created', 'target_id' => $patient->id];
    }

    private function mapAttributes(object $row, ?string $phone, array $ctx): array
    {
        $gender = match (strtolower((string) ($row->gender ?? ''))) {
            'm', 'male' => 'Male',
            'f', 'female' => 'Female',
            default => null,
        };

        $religionName = $row->religion_id ? ($ctx['srcReligions'][$row->religion_id] ?? null) : null;
        $religionId = $religionName ? ($ctx['religions'][$religionName] ?? null) : null;

        return [
            'firstname' => Str::limit(trim((string) $row->first_name), 120, ''),
            'lastname' => Str::limit(trim((string) $row->surname), 120, ''),
            'middlename' => $row->other_names ? Str::limit(trim((string) $row->other_names), 120, '') : null,
            'hospital_no' => $this->hospitalNumber($row),
            'gender' => $gender,
            'phone' => $phone,
            'date_of_birth' => $row->date_of_birth ?: null,
            'religion_id' => $religionId,
            'marital_status' => $row->marital_status ?: null,
            'occupation' => $row->occupation ? Str::limit((string) $row->occupation, 120, '') : null,
            'state_of_residence' => $this->stateName($row->state_residence_id ?? null, $ctx),
            'lga_of_residence' => $this->lgaName($row->lga_residence_id ?? null, $ctx),
            'state_of_origin' => $this->stateName($row->state_origin_id ?? null, $ctx),
            'lga_of_origin' => $this->lgaName($row->lga_origin_id ?? null, $ctx),
            'residential_address' => $row->address_residence ?: null,
            'next_of_kin_name' => $row->next_of_kin_name ? Str::limit((string) $row->next_of_kin_name, 120, '') : null,
            'next_of_kin_relationship' => $row->next_of_kin_relationship ? Str::limit((string) $row->next_of_kin_relationship, 120, '') : null,
            'next_of_kin_phone' => $row->next_of_kin_phone ? Str::limit((string) $row->next_of_kin_phone, 40, '') : null,
            'next_of_kin_address' => $row->next_of_kin_address ?: null,
            'branch_id' => $ctx['defaultBranch'],
        ];
    }

    private function hospitalNumber(object $row): string
    {
        $folder = trim((string) ($row->folder_number ?? ''));
        if ($folder !== '') {
            return Str::limit($folder, 60, '');
        }

        $system = trim((string) ($row->system_id ?? ''));
        if ($system !== '') {
            return Str::limit($system, 60, '');
        }

        return 'FMC-'.$row->id;
    }

    private function primaryPhone(int $patientId): ?string
    {
        $contact = DB::connection('fmc_source')->table('main_contact')
            ->where('patient_id', $patientId)
            ->orderBy('id')
            ->value('phone');

        return $contact ?: null;
    }

    private function uniqueEmail(object $row): string
    {
        $email = trim((string) ($row->email ?? ''));
        if ($email !== '' && str_contains($email, '@')) {
            return Str::limit($email, 180, '');
        }

        return 'patient-'.$row->id.'@fmc-kumo.migrated';
    }

    private function stateName($stateId, array $ctx): ?string
    {
        return $stateId ? ($ctx['srcStates'][$stateId] ?? null) : null;
    }

    private function lgaName($lgaId, array $ctx): ?string
    {
        return $lgaId ? ($ctx['srcLgas'][$lgaId] ?? null) : null;
    }
}
