<?php

namespace App\Livewire;

use App\Models\Procedure;
use App\Models\ProcedureOrder;
use Illuminate\Database\Eloquent\Builder;

class ProcedureOrders extends DataTable
{
    public const STATUSES = ['pending', 'in_progress', 'completed', 'cancelled'];

    public string $status = 'pending';

    public string $procedure_id = '';

    public function setStatus(string $status): void
    {
        if (in_array($status, self::STATUSES, true) && $this->status !== $status) {
            $this->status = $status;
            $this->resetPage();
            $this->dispatch('procedure-status-changed');
        }
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->procedure_id = '';
        $this->resetPage();
    }

    public function updated($property): void
    {
        parent::updated($property);

        if ($property === 'procedure_id') {
            $this->resetPage();
        }
    }

    protected function query(): Builder
    {
        return ProcedureOrder::with(['patient.user', 'procedure', 'user'])
            ->where('procedure_orders.status', $this->status)
            ->when($this->procedure_id !== '', fn (Builder $q) => $q->where('procedure_orders.procedure_id', $this->procedure_id));
    }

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

    protected function allowedSortColumns(): array
    {
        return ['created_at', 'patient_name', 'procedure_name', 'doctor_name'];
    }

    protected function applySort(Builder $query): void
    {
        $dir = $this->sortDirection;

        match ($this->sortBy) {
            'patient_name' => $query
                ->select('procedure_orders.*')
                ->leftJoin('patients', 'patients.id', '=', 'procedure_orders.patient_id')
                ->leftJoin('users', 'users.id', '=', 'patients.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('procedure_orders.id', $dir),
            'procedure_name' => $query
                ->select('procedure_orders.*')
                ->leftJoin('procedures', 'procedures.id', '=', 'procedure_orders.procedure_id')
                ->orderBy('procedures.name', $dir)
                ->orderBy('procedure_orders.id', $dir),
            'doctor_name' => $query
                ->select('procedure_orders.*')
                ->leftJoin('users', 'users.id', '=', 'procedure_orders.user_id')
                ->orderBy('users.lastname', $dir)
                ->orderBy('users.firstname', $dir)
                ->orderBy('procedure_orders.id', $dir),
            default => parent::applySort($query),
        };
    }

    public function render()
    {
        return view('livewire.procedure-orders', [
            'orders'       => $this->rows(),
            'procedures'   => Procedure::orderBy('name')->get(),
            'statusCounts' => ProcedureOrder::query()
                ->selectRaw('status, count(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
        ]);
    }
}
