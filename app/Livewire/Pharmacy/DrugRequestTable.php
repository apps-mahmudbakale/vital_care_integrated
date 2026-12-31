<?php

namespace App\Livewire\Pharmacy;

use App\Livewire\DataTable;
use App\Models\DrugRequest;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

abstract class DrugRequestTable extends DataTable
{
    public string $branch_id = '';

    public string $date_from = '';

    public string $date_to = '';

    #[On('pharmacy-requests-changed')]
    public function reloadRows(): void
    {
        // Re-render so the table picks up requests created/dispatched elsewhere.
    }

    public function updated($property): void
    {
        parent::updated($property);

        if (in_array($property, ['branch_id', 'date_from', 'date_to'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->branch_id = '';
        $this->date_from = '';
        $this->date_to = '';
        $this->resetPage();
    }

    /**
     * Eager loads + shared filters (branch, prescription date range).
     * Subclasses add their status constraint.
     */
    protected function baseQuery(): Builder
    {
        return DrugRequest::with(['patient.user', 'drug', 'generic', 'user', 'store'])
            ->when($this->branch_id !== '', fn (Builder $q) => $q->where('drug_requests.branch_id', $this->branch_id))
            ->when($this->date_from !== '', fn (Builder $q) => $q->whereDate('drug_requests.created_at', '>=', $this->date_from))
            ->when($this->date_to !== '', fn (Builder $q) => $q->whereDate('drug_requests.created_at', '<=', $this->date_to));
    }

    protected function applySearch(Builder $query): void
    {
        if (! $this->search) {
            return;
        }

        $query->where(function ($q) {
            $q->whereHas('patient.user', function ($uq) {
                $uq->where('firstname', 'like', "%{$this->search}%")
                    ->orWhere('lastname', 'like', "%{$this->search}%");
            })->orWhereHas('patient', function ($pq) {
                $pq->where('hospital_no', 'like', "%{$this->search}%");
            })->orWhereHas('generic', function ($gq) {
                $gq->where('name', 'like', "%{$this->search}%");
            })->orWhereHas('drug', function ($dq) {
                $dq->where('name', 'like', "%{$this->search}%");
            })->orWhere('drug_requests.bill_ref', 'like', "%{$this->search}%");
        });
    }

    protected function searchableColumns(): array
    {
        return [];
    }

    protected function allowedSortColumns(): array
    {
        return ['created_at', 'updated_at', 'bill_ref', 'patient_name', 'medication', 'requested_by'];
    }

    protected function applySort(Builder $query): void
    {
        $dir = $this->sortDirection;

        match ($this->sortBy) {
            'patient_name' => $query
                ->select('drug_requests.*')
                ->leftJoin('patients', 'patients.id', '=', 'drug_requests.patient_id')
                ->leftJoin('users', 'users.id', '=', 'patients.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('drug_requests.id', $dir),
            'requested_by' => $query
                ->select('drug_requests.*')
                ->leftJoin('users', 'users.id', '=', 'drug_requests.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('drug_requests.id', $dir),
            'medication' => $query
                ->select('drug_requests.*')
                ->leftJoin('drug_generics', 'drug_generics.id', '=', 'drug_requests.generic_id')
                ->leftJoin('drugs', 'drugs.id', '=', 'drug_requests.drug_id')
                ->orderByRaw("COALESCE(drug_generics.name, drugs.name) {$dir}")
                ->orderBy('drug_requests.id', $dir),
            default => parent::applySort($query),
        };
    }

    public function render()
    {
        return view('livewire.pharmacy.' . static::viewName(), [
            'drugRequests' => $this->rows(),
            'branches'     => \App\Models\Branch::orderBy('name')->get(['id', 'name']),
        ]);
    }

    abstract protected static function viewName(): string;
}
