<?php

namespace App\Console\Commands;

use App\Modules\DataMigration\Services\AdmissionMigrator;
use App\Modules\DataMigration\Services\ClinicalMigrator;
use App\Modules\DataMigration\Services\ExtrasMigrator;
use App\Modules\DataMigration\Services\FinancialMigrator;
use App\Modules\DataMigration\Services\LaboratoryMigrator;
use App\Modules\DataMigration\Services\MigrationSchema;
use App\Modules\DataMigration\Services\PatientMigrator;
use App\Modules\DataMigration\Services\PharmacyMigrator;
use App\Modules\DataMigration\Services\ProcedureMigrator;
use App\Modules\DataMigration\Services\RadiologyMigrator;
use App\Modules\DataMigration\Services\ReferenceDataMigrator;
use App\Modules\DataMigration\Services\SourceInspector;
use App\Modules\DataMigration\Services\VisitMigrator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FmcMigrate extends Command
{
    protected $signature = 'fmc:migrate
                            {module=patients : Module to migrate (reference|patients|visits|clinical|admissions|laboratory|pharmacy|procedures|radiology|financial|extras|all)}
                            {--dry-run : Preview without writing (patients/reference only)}
                            {--limit= : Max source records to process}
                            {--chunk=500 : Batch size}
                            {--after-id= : Resume after this source id}
                            {--only= : For reference module: run a single step}
                            {--status : Show migration status instead of running}';

    protected $description = 'Migrate historical FMC Kumo data from PostgreSQL source into the isolated MySQL target';

    public function handle(
        PatientMigrator $patients,
        ReferenceDataMigrator $reference,
        VisitMigrator $visits,
        ClinicalMigrator $clinical,
        AdmissionMigrator $admissions,
        LaboratoryMigrator $laboratory,
        PharmacyMigrator $pharmacy,
        ProcedureMigrator $procedures,
        RadiologyMigrator $radiology,
        FinancialMigrator $financial,
        ExtrasMigrator $extras,
        SourceInspector $source,
    ): int {
        MigrationSchema::ensure();

        if ($this->option('status')) {
            return $this->showStatus($source);
        }

        $module = $this->argument('module');
        $options = [
            'dry_run' => (bool) $this->option('dry-run'),
            'limit' => $this->option('limit'),
            'chunk' => (int) $this->option('chunk'),
            'after_id' => $this->option('after-id'),
            'only' => $this->option('only'),
        ];

        if ($module === 'all') {
            return $this->runAll([
                'patients' => fn () => $this->runPatients($patients, $options),
                'reference' => fn () => $this->runReference($reference, $options),
                'visits' => fn () => $this->runVisits($visits, $options),
                'clinical' => fn () => $this->runModule('clinical', $clinical->run($options)),
                'admissions' => fn () => $this->runModule('admissions', $admissions->run($options)),
                'laboratory' => fn () => $this->runModule('laboratory', $laboratory->run($options)),
                'pharmacy' => fn () => $this->runModule('pharmacy', $pharmacy->run($options)),
                'procedures' => fn () => $this->runModule('procedures', $procedures->run($options)),
                'radiology' => fn () => $this->runModule('radiology', $radiology->run($options)),
                'financial' => fn () => $this->runModule('financial', $financial->run($options)),
                'extras' => fn () => $this->runModule('extras', $extras->run($options)),
            ]);
        }

        return match ($module) {
            'patients' => $this->runPatients($patients, $options),
            'reference' => $this->runReference($reference, $options),
            'visits' => $this->runVisits($visits, $options),
            'clinical' => $this->runModule('clinical', $clinical->run($options)),
            'admissions' => $this->runModule('admissions', $admissions->run($options)),
            'laboratory' => $this->runModule('laboratory', $laboratory->run($options)),
            'pharmacy' => $this->runModule('pharmacy', $pharmacy->run($options)),
            'procedures' => $this->runModule('procedures', $procedures->run($options)),
            'radiology' => $this->runModule('radiology', $radiology->run($options)),
            'financial' => $this->runModule('financial', $financial->run($options)),
            'extras' => $this->runModule('extras', $extras->run($options)),
            default => $this->invalidModule($module),
        };
    }

    private function runAll(array $steps): int
    {
        foreach ($steps as $name => $step) {
            $this->info("=== {$name} ===");
            $code = $step();
            if ($code !== self::SUCCESS) {
                $this->error("Module {$name} failed — stopping.");
                return $code;
            }
        }

        $this->info('All modules completed.');

        return self::SUCCESS;
    }

    private function runPatients(PatientMigrator $patients, array $options): int
    {
        $this->info($options['dry_run'] ? 'DRY RUN — no writes will be performed' : 'Migrating patients...');

        $batch = $patients->run($options);

        $this->info(sprintf(
            'Done. Processed: %d | Created/matched: %d | Skipped/review: %d | Failed: %d',
            $batch->processed_records,
            $batch->successful_records,
            $batch->skipped_records,
            $batch->failed_records,
        ));

        return self::SUCCESS;
    }

    private function runReference(ReferenceDataMigrator $reference, array $options): int
    {
        $this->info('Migrating reference data...');
        $batch = $reference->run($options);

        $this->info(sprintf(
            'Done. Processed: %d | Success: %d | Skipped: %d | Failed: %d',
            $batch->processed_records,
            $batch->successful_records,
            $batch->skipped_records,
            $batch->failed_records,
        ));

        return self::SUCCESS;
    }

    private function runVisits(VisitMigrator $visits, array $options): int
    {
        $this->info('Migrating appointments + visits + consultation notes...');

        $appt = $visits->migrateAppointments($options);
        $this->line(sprintf('  appointments: %d total, %d migrated, %d skipped, %d failed',
            $appt['total'], $appt['success'], $appt['skipped'], $appt['failed']));

        $batch = $visits->run($options);
        $this->line(sprintf('  check_ins: processed %d, success %d, skipped %d, failed %d',
            $batch->processed_records, $batch->successful_records, $batch->skipped_records, $batch->failed_records));

        $notesBatch = \App\Modules\DataMigration\Models\MigrationBatch::create([
            'module' => 'visits.notes', 'status' => 'running', 'started_at' => now(), 'options' => $options,
        ]);
        $notes = $visits->migrateConsultationNotes($notesBatch->id, $options);
        $notesBatch->update([
            'status' => 'completed', 'finished_at' => now(),
            'total_records' => $notes['total'], 'successful_records' => $notes['success'],
            'skipped_records' => $notes['skipped'], 'failed_records' => $notes['failed'],
            'processed_records' => $notes['total'],
        ]);
        $this->line(sprintf('  consultation notes: %d total, %d migrated, %d skipped, %d failed',
            $notes['total'], $notes['success'], $notes['skipped'], $notes['failed']));

        return self::SUCCESS;
    }

    private function runModule(string $name, $batch): int
    {
        $this->info("Migrating {$name}...");
        $this->info(sprintf(
            'Done. Processed: %d | Success: %d | Skipped: %d | Failed: %d',
            $batch->processed_records,
            $batch->successful_records,
            $batch->skipped_records,
            $batch->failed_records,
        ));

        return self::SUCCESS;
    }

    private function showStatus(SourceInspector $source): int
    {
        $this->info('=== FMC Kumo source (PostgreSQL) ===');
        foreach ([
            'main_patient' => 'Patients',
            'main_patientvisit' => 'Visits',
            'main_consultationnote' => 'Consultation notes',
            'main_patientvital' => 'Vitals',
            'main_patientdiagnosis' => 'Diagnoses',
            'admissions_admission' => 'Admissions',
            'admissions_progressnote' => 'Progress notes',
            'lab_patientlab' => 'Lab requests',
            'lab_labresult' => 'Lab results',
            'lab_labresultdata' => 'Lab result items',
            'pharmacy_patientprescriptionline' => 'Prescription lines',
            'procedures_patientprocedure' => 'Procedures',
            'radiology_patientscan' => 'Radiology scans',
            'radiology_patientscannote' => 'Radiology notes',
            'main_bill' => 'Bills',
        ] as $table => $label) {
            $this->line(sprintf('  %-28s %8d', $label, $source->count($table)));
        }

        $this->info('=== Migration target (MySQL) ===');
        $target = 'fmc_target';
        foreach ([
            'patients' => 'Patients', 'check_ins' => 'Check-ins', 'diagnoses' => 'Diagnoses',
            'vital_readings' => 'Vital readings', 'admissions' => 'Admissions',
            'progress_reports' => 'Progress reports', 'lab_requests' => 'Lab requests',
            'lab_results' => 'Lab results', 'drug_requests' => 'Drug requests',
            'procedure_orders' => 'Procedure orders', 'radiology_requests' => 'Radiology requests',
            'billings' => 'Billings', 'payments' => 'Payments',
        ] as $table => $label) {
            $this->line('  '.sprintf('%-28s %8d', $label, DB::connection($target)->table($table)->count()));
        }

        $this->info('=== Patient mapping ===');
        $this->table(
            ['Status', 'Count'],
            collect(DB::connection($target)->table('migration_patient_mapping')
                ->selectRaw('status, count(*) as c')->groupBy('status')->get())
                ->map(fn ($r) => [$r->status, $r->c])->all()
        );

        return self::SUCCESS;
    }

    private function invalidModule(string $module): int
    {
        $this->error("Unknown module [{$module}]. Available: reference, patients, visits, clinical, admissions, laboratory, pharmacy, procedures, radiology, financial, extras, all");

        return self::FAILURE;
    }
}
