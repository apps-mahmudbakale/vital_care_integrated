<?php

namespace App\Modules\DataMigration\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\DataMigration\Models\MigrationBatch;
use App\Modules\DataMigration\Services\SourceInspector;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin dashboard for the FMC Kumo → Laravel data migration.
 * Read-only stats plus module run triggers (whitelisted modules only).
 */
class MigrationDashboardController extends Controller
{
    private const MODULES = [
        'reference', 'patients', 'visits', 'clinical', 'admissions',
        'laboratory', 'pharmacy', 'procedures', 'radiology', 'financial', 'extras',
    ];

    public function index(SourceInspector $source)
    {
        $target = 'fmc_target';

        $sourceStats = [];
        foreach ([
            'main_patient' => 'Patients',
            'main_patientvisit' => 'Visits',
            'main_consultationnote' => 'Consultation notes',
            'main_patientvital' => 'Vitals',
            'main_patientdiagnosis' => 'Patient diagnoses',
            'admissions_admission' => 'Admissions',
            'lab_patientlab' => 'Lab requests',
            'lab_labresult' => 'Lab results',
            'pharmacy_patientprescriptionline' => 'Prescription lines',
            'procedures_patientprocedure' => 'Procedures',
            'radiology_patientscan' => 'Radiology scans',
            'main_bill' => 'Bills',
        ] as $table => $label) {
            try {
                $sourceStats[$label] = $source->count($table);
            } catch (\Throwable) {
                $sourceStats[$label] = null;
            }
        }

        $targetStats = [];
        foreach ([
            'patients' => 'Patients',
            'check_ins' => 'Check-ins / visits',
            'diagnoses' => 'Diagnoses',
            'vital_readings' => 'Vital readings',
            'admissions' => 'Admissions',
            'progress_reports' => 'Progress reports',
            'lab_requests' => 'Lab requests',
            'lab_results' => 'Lab results',
            'drug_requests' => 'Drug requests',
            'procedure_orders' => 'Procedure orders',
            'radiology_requests' => 'Radiology requests',
            'billings' => 'Billings',
            'payments' => 'Payments',
        ] as $table => $label) {
            try {
                $targetStats[$label] = DB::connection($target)->table($table)->count();
            } catch (\Throwable) {
                $targetStats[$label] = null;
            }
        }

        $patientMapping = DB::connection($target)->table('migration_patient_mapping')
            ->selectRaw('status, count(*) as c')->groupBy('status')
            ->pluck('c', 'status')->all();

        $batches = MigrationBatch::orderByDesc('id')->limit(40)->get();

        $errors = DB::connection($target)->table('migration_errors')
            ->orderByDesc('id')->limit(25)->get();
        $errorCount = DB::connection($target)->table('migration_errors')->count();

        $totals = [
            'processed' => (int) MigrationBatch::sum('processed_records'),
            'success' => (int) MigrationBatch::sum('successful_records'),
            'skipped' => (int) MigrationBatch::sum('skipped_records'),
            'failed' => (int) MigrationBatch::sum('failed_records'),
        ];

        return view('migration.dashboard', [
            'sourceStats' => $sourceStats,
            'targetStats' => $targetStats,
            'patientMapping' => $patientMapping,
            'batches' => $batches,
            'errors' => $errors,
            'errorCount' => $errorCount,
            'totals' => $totals,
            'modules' => self::MODULES,
            'targetDb' => config("database.connections.{$target}.database"),
        ]);
    }

    public function run(string $module)
    {
        abort_unless(in_array($module, self::MODULES, true), 404);

        // Large modules can exceed the web request timeout — they are
        // resumable, so admins can re-run until the batch completes.
        set_time_limit(0);

        $exitCode = Artisan::call('fmc:migrate', ['module' => $module]);
        $output = trim(Artisan::output());

        return redirect()->route('app.migration.index')
            ->with($exitCode === 0 ? 'success' : 'error',
                "Module [{$module}] finished (exit {$exitCode}).\n".Str::limit($output, 2000));
    }
}
