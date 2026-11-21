<?php

namespace App\Http\Controllers;

use App\Exports\DialysisSessionExport;
use App\Models\DialysisMachine;
use App\Models\DialysisSession;
use App\Models\DialysisStation;
use App\Services\DialysisReportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class DialysisReportController extends Controller
{
    public function __construct(private DialysisReportService $reports) {}

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return [
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'status' => $request->input('status'),
            'station_id' => $request->input('station_id'),
            'machine_id' => $request->input('machine_id'),
        ];
    }

    public function register(Request $request)
    {
        $this->authorize('read-dialysis');

        return view('dialysis.reports.register', [
            'rows' => $this->reports->registerRows($this->filters($request)),
            'stations' => DialysisStation::orderBy('name')->get(),
            'machines' => DialysisMachine::orderBy('serial_no')->get(),
            'statuses' => DialysisSession::STATUSES,
            'filters' => $this->filters($request),
        ]);
    }

    public function exportRegister(Request $request)
    {
        $this->authorize('read-dialysis');

        $rows = $this->reports->registerRows($this->filters($request));
        $filename = 'dialysis-register-' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Session No', 'Patient', 'Hospital No', 'Date', 'Schedule', 'Station',
                'Machine', 'Status', 'Outcome', 'Bill Ref', 'Bill Status', 'Amount (₦)',
            ]);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['session_no'], $row['patient'], $row['hospital_no'], $row['date'],
                    $row['schedule'], $row['station'], $row['machine'], $row['status'],
                    $row['outcome'], $row['bill_ref'], $row['bill_status'], $row['amount'],
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function utilisation(Request $request)
    {
        $this->authorize('read-dialysis');

        return view('dialysis.reports.utilisation', [
            'stats' => $this->reports->utilisation($this->filters($request)),
            'filters' => $this->filters($request),
        ]);
    }

    public function summary(DialysisSession $dialysisSession)
    {
        $this->authorize('read-dialysis');

        $dialysisSession->loadMissing(['patient.user', 'dialysis', 'station', 'machine']);

        return view('dialysis.reports.session-summary', [
            'session' => $dialysisSession,
            'rows' => $this->reports->summaryRows($dialysisSession),
            'settings' => app(\App\Settings\SystemSettings::class),
        ]);
    }

    public function exportSession(DialysisSession $dialysisSession)
    {
        $this->authorize('read-dialysis');

        $rows = $this->reports->summaryRows($dialysisSession);

        return Excel::download(
            new DialysisSessionExport($rows),
            'dialysis-session-' . $dialysisSession->session_no . '.xlsx'
        );
    }
}
