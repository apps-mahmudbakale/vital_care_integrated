<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use Livewire\Component;

class Index extends Component
{
    public string $tab = 'inbound';

    private const TABS = ['inbound', 'active', 'discharged', 'beds'];

    public function setTab(string $tab): void
    {
        if (in_array($tab, self::TABS, true) && $this->tab !== $tab) {
            $this->tab = $tab;
            $this->dispatch('admission-tab-changed');
        }
    }

    public function render()
    {
        // Normalise invalid values back to the default tab.
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'inbound';
        }

        return view('livewire.admissions.index', [
            'inboundCount' => Admission::query()
                ->where('status', Admission::STATUS_ADMITTED)
                ->whereNull('bed_id')
                ->count(),
        ]);
    }
}
