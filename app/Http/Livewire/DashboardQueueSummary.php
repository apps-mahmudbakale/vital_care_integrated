<?php

namespace App\Http\Livewire;

use App\Services\QueueService;
use App\Models\QueueEntry;
use Livewire\Component;
use Livewire\WithPagination;

class DashboardQueueSummary extends Component
{
    use WithPagination;

    public $serviceType = 'consultation';
    public $status = 'waiting';
    public $priority = '';

    protected $queueService;

    public function mount()
    {
        $this->queueService = new QueueService();
    }

    public function getActiveWaitingCount()
    {
        return $this->queueService->getActiveWaitingCount(
            $this->serviceType,
            null // department will be determined by user's branch
        );
    }

    public function getRecentQueueEntries()
    {
        return $this->queueService->getQueueEntries(
            $this->serviceType,
            'waiting',
            null,
            null
        )->take(5);
    }

    public function render()
    {
        return view('livewire.dashboard.queue-summary');
    }
}