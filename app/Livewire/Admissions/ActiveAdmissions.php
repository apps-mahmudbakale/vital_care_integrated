<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use Illuminate\Database\Eloquent\Builder;

class ActiveAdmissions extends AdmissionDataTable
{
    public string $sortBy = 'admitted_at';

    protected function query(): Builder
    {
        return $this->applyListFilters(
            Admission::with(['patient.user', 'ward', 'bed'])
                ->where('admissions.status', Admission::STATUS_ADMITTED)
        );
    }

    protected function allowedSortColumns(): array
    {
        return ['admitted_at', 'created_at', 'patient_name', 'hospital_no', 'ward_name', 'bed_name'];
    }

    public function render()
    {
        return view('livewire.admissions.active-admissions', [
            'admissions'      => $this->rows(),
            'wards'           => $this->wardOptions(),
            'admissionPatients' => $this->patientOptions(Admission::STATUS_ADMITTED, null),
        ]);
    }
}
