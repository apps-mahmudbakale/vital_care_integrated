<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisFluidEntry;
use App\Models\DialysisSession;
use Illuminate\Validation\Rule;
use Livewire\Component;

class FluidChart extends Component
{
    public DialysisSession $dialysisSession;

    public string $route = 'iv';
    public string $volume = '';
    public string $administeredAt = '';
    public string $notes = '';

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
        $this->administeredAt = now()->format('Y-m-d\TH:i');
    }

    public function addEntry(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'route' => ['required', Rule::in(array_keys(DialysisFluidEntry::ROUTES))],
            'volume' => ['required', 'numeric', 'min:0'],
            'administeredAt' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->dialysisSession->fluidEntries()->create([
            'branch_id' => $this->dialysisSession->branch_id,
            'user_id' => auth()->id(),
            'route' => $this->route,
            'volume' => $this->volume,
            'administered_at' => $this->administeredAt,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ]);

        $this->reset(['volume', 'notes']);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Fluid entry recorded.']);
    }

    public function deleteEntry(int $entryId): void
    {
        $this->authorize('update-dialysis');

        $this->dialysisSession->fluidEntries()->findOrFail($entryId)->delete();
    }

    public function render()
    {
        $entries = $this->dialysisSession->fluidEntries()
            ->with('user')
            ->orderByDesc('administered_at')
            ->get();

        return view('livewire.dialysis.fluid-chart', [
            'entries' => $entries,
            'totalVolume' => (float) $entries->sum('volume'),
        ]);
    }
}
