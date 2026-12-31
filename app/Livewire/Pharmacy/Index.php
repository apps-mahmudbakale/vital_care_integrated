<?php

namespace App\Livewire\Pharmacy;

use App\Models\DrugRequest;
use Livewire\Attributes\On;
use Livewire\Component;

class Index extends Component
{
    public string $tab = 'pending';

    private const TABS = ['pending', 'packaged', 'history'];

    public function setTab(string $tab): void
    {
        if (in_array($tab, self::TABS, true) && $this->tab !== $tab) {
            $this->tab = $tab;
            $this->dispatch('pharmacy-tab-changed');
        }
    }

    #[On('pharmacy-requests-changed')]
    public function refreshCounts(): void
    {
        // Re-render so tab badge counts pick up changes made elsewhere.
    }

    public function render()
    {
        // Normalise invalid values back to the default tab.
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'pending';
        }

        $counts = DrugRequest::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('livewire.pharmacy.index', [
            'pendingCount'  => $counts['pending'] ?? 0,
            'packagedCount' => $counts['packaged'] ?? 0,
            'historyCount'  => ($counts['done'] ?? 0) + ($counts['cancelled'] ?? 0),
        ]);
    }
}
