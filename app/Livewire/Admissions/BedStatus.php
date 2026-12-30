<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\Patient;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

class BedStatus extends Component
{
    public string $patient_id = '';

    public string $ward_id = '';

    public bool $availableOnly = false;

    public function render()
    {
        $wards = Ward::query()
            ->when($this->ward_id !== '', fn (Builder $q) => $q->where('id', $this->ward_id))
            ->when($this->patient_id !== '', function (Builder $wardQuery) {
                $wardQuery->whereHas('beds.admissions', function (Builder $admissionQuery) {
                    $admissionQuery
                        ->where('status', Admission::STATUS_ADMITTED)
                        ->where('patient_id', $this->patient_id);
                });
            })
            ->with([
                'beds' => function ($bedQuery) {
                    $bedQuery
                        ->with([
                            'admissions' => function ($admissionQuery) {
                                $admissionQuery
                                    ->where('status', Admission::STATUS_ADMITTED)
                                    ->when($this->patient_id !== '', function ($q) {
                                        $q->where('patient_id', $this->patient_id);
                                    })
                                    ->with('patient.user');
                            }
                        ])
                        ->orderBy('name');
                }
            ])
            ->orderBy('name')
            ->get();

        return view('livewire.admissions.bed-status', [
            'wardRows'     => $wards,
            'wards'        => Ward::orderBy('name')->get(),
            'bedPatients'  => $this->bedPatientOptions(),
        ]);
    }

    /**
     * Patients currently occupying a bed, for the filter dropdown.
     */
    private function bedPatientOptions(): Collection
    {
        $patientIds = Admission::query()
            ->where('status', Admission::STATUS_ADMITTED)
            ->whereNotNull('bed_id')
            ->distinct()
            ->pluck('patient_id');

        return Patient::query()
            ->with('user')
            ->whereIn('id', $patientIds)
            ->get()
            ->sortBy(fn (Patient $patient) => $patient->user?->FullName() ?? '')
            ->values();
    }
}
