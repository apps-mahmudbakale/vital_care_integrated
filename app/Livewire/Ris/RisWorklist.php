<?php

namespace App\Livewire\Ris;

use App\Models\RisOrder;
use Livewire\Component;
use Livewire\WithPagination;

class RisWorklist extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $status = '';

    public string $priority = '';

    public int $perPage = 20;

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
        'priority' => ['except' => ''],
    ];

    public function updating()
    {
        $this->resetPage();
    }

    public function getFilteredQuery()
    {
        $query = RisOrder::query()
            ->where('branch_id', session('active_branch_id'))
            ->with(['category', 'test.category', 'radiologistProfile.user', 'patient.user', 'createdBy']);

        // Search by subject name or order_ref
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('subject_name', 'like', "%{$this->search}%")
                    ->orWhere('order_ref', 'like', "%{$this->search}%");
            });
        }

        // Filter by status
        if ($this->status) {
            $query->where('status', $this->status);
        }

        // Filter by priority
        if ($this->priority) {
            $query->where('priority', $this->priority);
        }

        return $query->latest('created_at');
    }

    public function render()
    {
        $orders = $this->getFilteredQuery()->paginate($this->perPage);
        $statuses = ['Pending', 'Assigned', 'Reported', 'Completed'];
        $priorities = ['Routine', 'Urgent', 'STAT'];

        return view('livewire.ris.worklist', compact('orders', 'statuses', 'priorities'));
    }
}
