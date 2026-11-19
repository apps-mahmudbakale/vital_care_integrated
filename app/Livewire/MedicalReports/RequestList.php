<?php

namespace App\Livewire\MedicalReports;

use App\Models\MedicalReportCatalog;
use App\Models\Patient;
use App\Models\PatientMedicalReport;
use App\Services\MedicalReportService;
use Livewire\Component;
use Livewire\WithPagination;

class RequestList extends Component
{
    use WithPagination;

    public string $status = PatientMedicalReport::STATUS_PENDING;
    public $patientId = '';

    public bool $showNewForm = false;
    public $newPatientId = '';
    public $newReportId = '';

    public bool $showFindingsForm = false;
    public $findingsReportId = null;
    public $findings = '';

    protected $queryString = ['status', 'patientId'];

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingPatientId(): void
    {
        $this->resetPage();
    }

    public function openNewForm(): void
    {
        $this->authorize('create-medical-report');
        $this->reset(['newPatientId', 'newReportId', 'showNewForm']);
        $this->showNewForm = true;
    }

    public function submitRequest(): void
    {
        $this->authorize('create-medical-report');

        $this->validate([
            'newPatientId' => ['required', 'exists:patients,id'],
            'newReportId' => ['required', 'exists:medical_report_catalog,id'],
        ]);

        app(MedicalReportService::class)->create([
            'patient_id' => $this->newPatientId,
            'report_id' => $this->newReportId,
        ]);

        $this->reset(['newPatientId', 'newReportId', 'showNewForm']);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medical report requested and billed.']);
    }

    public function openFindingsForm(int $id): void
    {
        $this->authorize('update-medical-report');
        $report = PatientMedicalReport::findOrFail($id);

        if (!$report->canTransitionTo(PatientMedicalReport::STATUS_UNAPPROVED)) {
            $this->dispatch('notify', ['type' => 'error', 'message' => 'Findings cannot be added to this report.']);

            return;
        }

        $this->reset(['findings', 'showFindingsForm']);
        $this->findingsReportId = $id;
        $this->showFindingsForm = true;
    }

    public function submitFindings(): void
    {
        $this->authorize('update-medical-report');

        $this->validate([
            'findings' => ['required', 'string'],
            'findingsReportId' => ['required', 'exists:patient_medical_reports,id'],
        ]);

        try {
            app(MedicalReportService::class)->addFindings(
                PatientMedicalReport::findOrFail($this->findingsReportId),
                $this->findings
            );
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->reset(['findings', 'findingsReportId', 'showFindingsForm']);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Findings saved. Awaiting approval.']);
    }

    public function approve(int $id): void
    {
        $this->authorize('approve-medical-report');

        try {
            app(MedicalReportService::class)->approve(PatientMedicalReport::findOrFail($id));
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medical report approved.']);
    }

    public function cancel(int $id): void
    {
        $this->authorize('cancel-medical-report');

        try {
            app(MedicalReportService::class)->cancel(PatientMedicalReport::findOrFail($id));
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medical report cancelled and bill voided.']);
    }

    public function render()
    {
        $reports = PatientMedicalReport::with(['patient.user', 'catalog', 'createdBy', 'noteAuthor', 'approvedBy'])
            ->where('status', $this->status)
            ->when($this->patientId, fn ($query) => $query->where('patient_id', $this->patientId))
            ->latest()
            ->paginate(15);

        return view('livewire.medical-reports.request-list', [
            'reports' => $reports,
            'patients' => Patient::with('user')->orderBy('hospital_no')->get(),
            'catalog' => MedicalReportCatalog::where('active', true)->orderBy('name')->get(),
            'statuses' => PatientMedicalReport::STATUSES,
        ]);
    }
}
