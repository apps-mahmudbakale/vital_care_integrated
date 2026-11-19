<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\FluidEntry;
use Livewire\Component;

class FluidChart extends Component
{
    public Admission $admission;

    public $recorded_at;
    public $route = 'oral';
    public $intake_ml = 0;
    public $output_ml = 0;
    public $urine_ml = 0;
    public $vomit_ml = 0;
    public $drain_ml = 0;
    public $notes;

    protected $rules = [
        'recorded_at' => 'required|date',
        'route' => 'required|in:oral,iv,ng,other',
        'intake_ml' => 'nullable|numeric|min:0',
        'output_ml' => 'nullable|numeric|min:0',
        'urine_ml' => 'nullable|numeric|min:0',
        'vomit_ml' => 'nullable|numeric|min:0',
        'drain_ml' => 'nullable|numeric|min:0',
        'notes' => 'nullable|string|max:500',
    ];

    public function mount(Admission $admission): void
    {
        $this->admission = $admission;
        $this->recorded_at = now()->format('Y-m-d\TH:i');
    }

    public function addEntry(): void
    {
        $data = $this->validate();

        FluidEntry::create([
            'admission_id' => $this->admission->id,
            'recorded_by' => auth()->id(),
            'recorded_at' => $data['recorded_at'],
            'route' => $data['route'],
            'intake_ml' => $data['intake_ml'] ?? 0,
            'output_ml' => $data['output_ml'] ?? 0,
            'urine_ml' => $data['urine_ml'] ?? 0,
            'vomit_ml' => $data['vomit_ml'] ?? 0,
            'drain_ml' => $data['drain_ml'] ?? 0,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->reset(['intake_ml', 'output_ml', 'urine_ml', 'vomit_ml', 'drain_ml', 'notes']);
        $this->route = 'oral';
        $this->recorded_at = now()->format('Y-m-d\TH:i');

        $this->admission->load('fluidEntries');

        $this->dispatch('notify', ['type' => 'success', 'message' => 'Fluid entry recorded.']);
    }

    public function deleteEntry(int $id): void
    {
        $entry = FluidEntry::where('admission_id', $this->admission->id)->findOrFail($id);

        if ($entry->recorded_by !== auth()->id() && !auth()->user()?->hasRole('admin')) {
            $this->dispatch('notify', ['type' => 'error', 'message' => 'Only the recorder or an administrator can delete this entry.']);

            return;
        }

        $entry->delete();
        $this->admission->load('fluidEntries');
    }

    public function render()
    {
        $entries = $this->admission->fluidEntries()->with('recorder')->get();

        return view('livewire.admissions.fluid-chart', [
            'entries' => $entries->sortByDesc('recorded_at'),
            'intakeTotal' => (float) $entries->sum('intake_ml'),
            'outputTotal' => (float) $entries->sum('output_ml'),
            'balance' => (float) $entries->sum('intake_ml') - (float) $entries->sum('output_ml'),
        ]);
    }
}
