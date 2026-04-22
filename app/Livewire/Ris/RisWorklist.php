<?php

namespace App\Livewire\Ris;

use App\Models\RisOrder;
use App\Models\RadiologyCategory;
use Livewire\Component;
use Livewire\WithPagination;

class RisWorklist extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public string $categoryId = '';
    public string $priority = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 20;

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
        'categoryId' => ['except' => ''],
        'priority' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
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

        // Filter by category
        if ($this->categoryId) {
            $query->whereHas('test', function ($q) {
                $q->where('radiology_category_id', $this->categoryId);
            });
        }

        // Filter by priority
        if ($this->priority) {
            $query->where('priority', $this->priority);
        }

        // Filter by date range
        if ($this->dateFrom) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        return $query->latest('created_at');
    }

    public function render()
    {
        $orders = $this->getFilteredQuery()->paginate($this->perPage);
        $categories = RadiologyCategory::orderBy('name')->get();
        $statuses = ['Pending', 'Assigned', 'Reported', 'Completed'];
        $priorities = ['Routine', 'Urgent', 'STAT'];

        return view('livewire.ris.worklist', compact('orders', 'categories', 'statuses', 'priorities'));
    }
}
