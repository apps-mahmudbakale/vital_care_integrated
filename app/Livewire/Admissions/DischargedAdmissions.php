<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DischargedAdmissions extends AdmissionDataTable
{
    public string $sortBy = 'discharged_at';

    public string $discharged_from = '';

    public string $discharged_to = '';

    public function updated($property): void
    {
        parent::updated($property);

        if (in_array($property, ['discharged_from', 'discharged_to'], true)) {
            $this->resetPage();
        }
    }

    protected function query(): Builder
    {
        $query = $this->applyListFilters(
            Admission::with(['patient.user', 'ward', 'bed'])
                ->where('admissions.status', Admission::STATUS_DISCHARGED)
        );

        $from = $this->parseDate($this->discharged_from);
        $to = $this->parseDate($this->discharged_to, true);

        return $query
            ->when($from, fn (Builder $q) => $q->where('admissions.discharged_at', '>=', $from))
            ->when($to, fn (Builder $q) => $q->where('admissions.discharged_at', '<=', $to));
    }

    private function parseDate(string $value, bool $endOfDay = false): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            $date = Carbon::parse($value);

            return $endOfDay ? $date->endOfDay() : $date->startOfDay();
        } catch (\Exception) {
            return null;
        }
    }

    protected function allowedSortColumns(): array
    {
        return ['admitted_at', 'discharged_at', 'created_at', 'patient_name', 'ward_name', 'bed_name', 'outcome'];
    }

    public function render()
    {
        return view('livewire.admissions.discharged-admissions', [
            'admissions'      => $this->rows(),
            'wards'           => $this->wardOptions(),
            'admissionPatients' => $this->patientOptions(Admission::STATUS_DISCHARGED, null),
        ]);
    }
}
