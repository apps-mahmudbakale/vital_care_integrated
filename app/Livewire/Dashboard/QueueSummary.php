<?php

namespace App\Livewire\Dashboard;

use Livewire\Component;

class QueueSummary extends Component
{
    public $activeWaitingCount = 0;
    public $recentQueueEntries = [];

    public function mount()
    {
        // Try to load queue data if the models/tables exist
        try {
            $this->activeWaitingCount = \App\Models\QueueEntry::where('status', 'waiting')->count();

            $this->recentQueueEntries = \App\Models\QueueEntry::with('patient.user')
                ->where('status', 'waiting')
                ->orderBy('created_at', 'desc')
                ->take(5)
                ->get();
        } catch (\Exception $e) {
            // Models or tables may not exist yet — fail gracefully
            $this->activeWaitingCount = 0;
            $this->recentQueueEntries = collect();
        }
    }

    public function render()
    {
        return view('livewire.dashboard.queue-summary');
    }
}
