<?php

namespace App\Http\Controllers;

use App\Models\PatientMedicalReport;
use App\Settings\SystemSettings;

class MedicalReportController extends Controller
{
    public function index()
    {
        return view('medical-reports.index');
    }

    public function show(PatientMedicalReport $patientMedicalReport)
    {
        return view('medical-reports.show', ['report' => $patientMedicalReport]);
    }

    public function print(PatientMedicalReport $patientMedicalReport)
    {
        // Pass branding explicitly so the standalone print view never depends
        // on a layout view composer.
        return view('medical-reports.print', [
            'report' => $patientMedicalReport->load(['patient.user', 'catalog', 'approvedBy', 'noteAuthor', 'notes.user']),
            'settings' => app(SystemSettings::class),
        ]);
    }

    public function settings()
    {
        return view('medical-reports.settings');
    }
}
