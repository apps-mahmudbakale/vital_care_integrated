<?php

namespace App\Livewire\Antenatal;

use App\Models\AntenatalEnrollment;
use App\Models\Billing;
use App\Models\Diagnosis;
use App\Models\DrugRequest;
use App\Models\LabRequest;
use App\Models\RadiologyRequest;
use App\Services\AntenatalEnrollmentService;
use App\Services\AntenatalService;
use Livewire\Component;

class EnrollmentProfile extends Component
{
    public AntenatalEnrollment $enrollment;
    public string $tab = 'visits';
    public bool $showDetails = false;
    public bool $showHistory = false;

    public function mount(AntenatalEnrollment $enrollment): void
    {
        abort_unless(auth()->user()?->can('read-antenatal'), 403);
        $this->enrollment = $enrollment;
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function completeEnrollment(): void
    {
        abort_unless(auth()->user()?->can('update-antenatal'), 403);

        $this->enrollment->complete();
        $this->dispatch('notify', message: 'Antenatal episode closed.', type: 'success');
    }

    public function reopenEnrollment(): void
    {
        abort_unless(auth()->user()?->can('update-antenatal'), 403);

        $this->enrollment->reopen();
        $this->dispatch('notify', message: 'Antenatal episode reopened.', type: 'success');
    }

    public function deleteEnrollment()
    {
        abort_unless(auth()->user()?->can('delete-antenatal'), 403);

        $this->enrollment->delete();

        return redirect()->route('app.antenatal-enrollments.index')
            ->with('success', 'Antenatal enrollment deleted.');
    }

    public function getEddProperty(): string
    {
        return $this->enrollment->edd?->format('M d, Y') ?? 'N/A';
    }

    public function getGestationalAgeProperty(): string
    {
        return $this->enrollment->gestational_age;
    }

    public function getPackagePaidProperty(): bool
    {
        return app(AntenatalService::class)->packageIsPaid($this->enrollment);
    }

    public function getUsageDataProperty(): array
    {
        return app(AntenatalEnrollmentService::class)->usageData($this->enrollment);
    }

    public function render()
    {
        $enrollmentId = $this->enrollment->id;

        return view('livewire.antenatal.enrollment-profile', [
            'visits' => $this->enrollment->visits()->latest('visit_date')->get(),
            'diagnoses' => Diagnosis::where('antenatal_enrollment_id', $enrollmentId)
                ->with('icd10')->latest()->get(),
            'labRequests' => LabRequest::where('antenatal_enrollment_id', $enrollmentId)
                ->with('test')->latest()->get(),
            'radiologyRequests' => RadiologyRequest::where('antenatal_enrollment_id', $enrollmentId)
                ->with('test')->latest()->get(),
            'drugRequests' => DrugRequest::where('antenatal_enrollment_id', $enrollmentId)
                ->with(['drug', 'generic'])->latest()->get(),
            'notes' => $this->enrollment->notes()->with('user')->latest()->get(),
            'bills' => $this->enrollment->bill_ref
                ? Billing::where('bill_ref', $this->enrollment->bill_ref)->latest()->get()
                : collect(),
            'edd' => $this->edd,
            'gestationalAge' => $this->gestational_age,
            'packagePaid' => $this->package_paid,
            'usageData' => $this->usage_data,
        ]);
    }
}
