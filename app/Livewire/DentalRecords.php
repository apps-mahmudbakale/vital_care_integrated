<?php

namespace App\Livewire;

use App\Models\DentalRecord;
use Illuminate\Database\Eloquent\Builder;

class DentalRecords extends DataTable
{
    public string $sortBy = 'visit_date';

    public function mount(): void
    {
        $this->sortDirection = 'desc';
    }

    protected function query(): Builder
    {
        return DentalRecord::query()
            ->with(['patient.user', 'user'])
            ->select('dental_records.*');
    }

    protected function allowedSortColumns(): array
    {
        return ['visit_date', 'patient_name', 'provider', 'created_at'];
    }

    protected function applySearch(Builder $query): void
    {
        if (! $this->search) {
            return;
        }

        $search = $this->search;
        $query->where(function (Builder $q) use ($search) {
            $q->where('chief_complaint', 'like', "%{$search}%")
                ->orWhere('diagnosis', 'like', "%{$search}%")
                ->orWhereHas('patient.user', function (Builder $uq) use ($search) {
                    $uq->where('firstname', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%");
                })
                ->orWhereHas('patient', function (Builder $pq) use ($search) {
                    $pq->where('hospital_no', 'like', "%{$search}%");
                });
        });
    }

    protected function applySort(Builder $query): void
    {
        match ($this->sortBy) {
            'patient_name' => $query
                ->leftJoin('patients', 'patients.id', '=', 'dental_records.patient_id')
                ->leftJoin('users', 'users.id', '=', 'patients.user_id')
                ->orderBy('users.lastname', $this->sortDirection)
                ->orderBy('users.firstname', $this->sortDirection)
                ->orderBy('dental_records.id', $this->sortDirection),
            'provider' => $query
                ->leftJoin('users as provider_users', 'provider_users.id', '=', 'dental_records.user_id')
                ->orderBy('provider_users.lastname', $this->sortDirection)
                ->orderBy('provider_users.firstname', $this->sortDirection)
                ->orderBy('dental_records.id', $this->sortDirection),
            default => $query->orderBy('dental_records.' . $this->sortBy, $this->sortDirection),
        };
    }

    public function render()
    {
        return view('livewire.dental-records', [
            'rows' => $this->rows(),
        ]);
    }
}
