<?php

namespace App\Http\Controllers;

use App\Exports\AntenatalVisitExport;
use App\Models\AntenatalEnrollment;
use App\Models\AntenatalPackage;
use App\Models\AntenatalVisit;
use App\Services\AntenatalReportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AntenatalReportController extends Controller
{
    public function __construct(private AntenatalReportService $reports) {}

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return [
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'status' => $request->input('status', 'all'),
            'package_id' => $request->input('package_id'),
            'enrollment_id' => $request->input('enrollment_id'),
        ];
    }

    public function register(Request $request)
    {
        $this->authorize('read-antenatal');
        $filters = $this->filters($request);

        return view('antenatal.reports.register', [
            'rows' => $this->reports->registerRows($filters),
            'packages' => AntenatalPackage::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function exportRegister(Request $request)
    {
        $this->authorize('read-antenatal');
        $rows = $this->reports->registerRows($this->filters($request));
        $filename = 'antenatal-register-' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Enrollment No', 'Patient', 'Hospital No', 'Enrollment Date', 'LMP', 'EDD',
                'Gestational Age', 'Gravida', 'Parity', 'Package', 'Status', 'Payment State', 'Bill Ref',
            ]);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['enrollment_no'],
                    $row['patient'],
                    $row['hospital_no'],
                    $row['enrolled_at'],
                    $row['lmp'],
                    $row['edd'],
                    $row['gestational_age'],
                    $row['gravida'],
                    $row['parity'],
                    $row['package'],
                    $row['status'],
                    $row['payment_state'],
                    $row['bill_ref'],
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function visits(Request $request)
    {
        $this->authorize('read-antenatal');
        $filters = $this->filters($request);

        return view('antenatal.reports.visits', [
            'rows' => $this->reports->visitRows($filters),
            'enrollments' => AntenatalEnrollment::with('patient.user')->orderByDesc('id')->limit(100)->get(),
            'filters' => $filters,
        ]);
    }

    public function exportVisits(Request $request)
    {
        $this->authorize('read-antenatal');
        $rows = $this->reports->visitRows($this->filters($request));
        $filename = 'antenatal-visits-' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new AntenatalVisitExport($rows), $filename);
    }

    public function reconcile(AntenatalEnrollment $antenatal_enrollment)
    {
        $this->authorize('read-antenatal');
        $antenatal_enrollment->loadMissing(['patient.user', 'package']);

        return view('antenatal.reports.reconciliation', [
            'enrollment' => $antenatal_enrollment,
            'reconciliation' => $this->reports->reconciliation($antenatal_enrollment),
        ]);
    }

    public function printVisit(AntenatalVisit $visit)
    {
        $this->authorize('read-antenatal');
        $visit->loadMissing([
            'enrollment.patient.user',
            'enrollment.package',
            'author',
            'notes.user',
            'vitals.reference',
            'diagnoses.icd10',
            'labRequests.test',
            'radiologyRequests.test',
            'drugRequests.drug',
        ]);

        return view('antenatal.reports.visit-print', [
            'visit' => $visit,
            'enrollment' => $visit->enrollment,
        ]);
    }
}
