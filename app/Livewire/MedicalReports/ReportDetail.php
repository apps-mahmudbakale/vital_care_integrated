<?php

namespace App\Livewire\MedicalReports;

use App\Models\PatientMedicalReport;
use App\Services\MedicalReportService;
use Livewire\Component;

class ReportDetail extends Component
{
    public PatientMedicalReport $report;

    public string $note = '';
    public string $noteType = PatientMedicalReport::NOTE_GENERAL;

    protected $rules = [
        'note' => ['required', 'string'],
        'noteType' => ['required', 'in:note,findings'],
    ];

    public function mount(PatientMedicalReport $report): void
    {
        $this->report = $report;
    }

    public function addNote(): void
    {
        $this->authorize('update-medical-report');
        $this->validate();

        if ($this->noteType === PatientMedicalReport::NOTE_FINDINGS) {
            try {
                $this->report = app(MedicalReportService::class)->addFindings($this->report, $this->note);
            } catch (\InvalidArgumentException $exception) {
                $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

                return;
            }

            $message = 'Findings saved. Awaiting approval.';
        } else {
            try {
                app(MedicalReportService::class)->addNote($this->report, $this->note);
            } catch (\InvalidArgumentException $exception) {
                $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

                return;
            }

            $this->report->refresh();
            $message = 'Note added.';
        }

        $this->reset(['note']);
        $this->dispatch('notify', ['type' => 'success', 'message' => $message]);
    }

    public function approve(): void
    {
        $this->authorize('approve-medical-report');

        try {
            $this->report = app(MedicalReportService::class)->approve($this->report);
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medical report approved.']);
    }

    public function cancel(): void
    {
        $this->authorize('cancel-medical-report');

        try {
            $this->report = app(MedicalReportService::class)->cancel($this->report);
        } catch (\InvalidArgumentException $exception) {
            $this->dispatch('notify', ['type' => 'error', 'message' => $exception->getMessage()]);

            return;
        }

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Medical report cancelled and bill voided.']);
    }

    public function render()
    {
        return view('livewire.medical-reports.report-detail', [
            'notes' => $this->report->notes()->with('user')->latest()->get(),
        ]);
    }
}
