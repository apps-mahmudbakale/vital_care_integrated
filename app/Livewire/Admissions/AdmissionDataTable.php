<?php

namespace App\Livewire\Admissions;

use App\Livewire\DataTable;
use App\Models\Admission;
use App\Models\Patient;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

abstract class AdmissionDataTable extends DataTable
{
    public string $patient_id = '';

    public string $ward_id = '';

    public function updated($property): void
    {
        parent::updated($property);

        if (in_array($property, ['patient_id', 'ward_id'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Patient filter options are built from the full (unfiltered) queue for
     * the given admission status so they do not shrink when a filter is
     * applied. Pass $hasBed to restrict to patients with/without a bed.
     */
    protected function patientOptions(string $status, ?bool $hasBed): Collection
    {
        $query = Admission::query()->where('admissions.status', $status);

        if ($hasBed === true) {
            $query->whereNotNull('admissions.bed_id');
        } elseif ($hasBed === false) {
            $query->whereNull('admissions.bed_id');
        }

        $patientIds = $query->distinct()->pluck('patient_id');

        return Patient::query()
            ->with('user')
            ->whereIn('id', $patientIds)
            ->get()
            ->sortBy(fn (Patient $patient) => $patient->user?->FullName() ?? '')
            ->values();
    }

    protected function wardOptions()
    {
        return Ward::orderBy('name')->get();
    }

    protected function applyListFilters(Builder $query): Builder
    {
        return $query
            ->when($this->patient_id !== '', fn (Builder $q) => $q->where('admissions.patient_id', $this->patient_id))
            ->when($this->ward_id !== '', fn (Builder $q) => $q->where('admissions.ward_id', $this->ward_id));
    }

    /**
     * Search spans the patient's name and hospital number — neither is a
     * column on the admissions table, so the base column search cannot
     * express it.
     */
    protected function applySearch(Builder $query): void
    {
        if (! $this->search) {
            return;
        }

        $query->whereHas('patient', function ($q) {
            $q->whereHas('user', function ($uq) {
                $uq->where('firstname', 'like', "%{$this->search}%")
                    ->orWhere('lastname', 'like', "%{$this->search}%");
            })->orWhere('hospital_no', 'like', "%{$this->search}%");
        });
    }

    protected function searchableColumns(): array
    {
        return [];
    }

    /**
     * Sort keys like "patient_name"/"ward_name"/"bed_name"/"hospital_no"
     * live on related tables, so they are resolved through left joins.
     * Everything else is treated as a column on the admissions table.
     */
    protected function applySort(Builder $query): void
    {
        $dir = $this->sortDirection;

        match ($this->sortBy) {
            'patient_name' => $query
                ->select('admissions.*')
                ->leftJoin('patients', 'patients.id', '=', 'admissions.patient_id')
                ->leftJoin('users', 'users.id', '=', 'patients.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('admissions.id', $dir),
            'hospital_no' => $query
                ->select('admissions.*')
                ->leftJoin('patients', 'patients.id', '=', 'admissions.patient_id')
                ->orderBy('patients.hospital_no', $dir)
                ->orderBy('admissions.id', $dir),
            'ward_name' => $query
                ->select('admissions.*')
                ->leftJoin('wards', 'wards.id', '=', 'admissions.ward_id')
                ->orderBy('wards.name', $dir)
                ->orderBy('admissions.id', $dir),
            'bed_name' => $query
                ->select('admissions.*')
                ->leftJoin('beds', 'beds.id', '=', 'admissions.bed_id')
                ->orderBy('beds.name', $dir)
                ->orderBy('admissions.id', $dir),
            default => $query->orderBy($this->sortBy, $dir),
        };
    }
}
