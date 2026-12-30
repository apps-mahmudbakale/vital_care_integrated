<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use Illuminate\Database\Eloquent\Builder;

class InboundAdmissions extends AdmissionDataTable
{
    public string $sortBy = 'admitted_at';

    protected function query(): Builder
    {
        return $this->applyListFilters(
            Admission::with(['patient.user', 'ward', 'bed'])
                ->where('admissions.status', Admission::STATUS_ADMITTED)
                ->whereNull('admissions.bed_id')
        );
    }

    protected function allowedSortColumns(): array
    {
        return ['admitted_at', 'created_at', 'patient_name', 'ward_name'];
    }

    public function render()
    {
        return view('livewire.admissions.inbound-admissions', [
            'admissions'    => $this->rows(),
            'wards'         => $this->wardOptions(),
            'requestPatients' => $this->patientOptions(Admission::STATUS_ADMITTED, false),
        ]);
    }
}
