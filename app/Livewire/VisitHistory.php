<?php

namespace App\Livewire;

use Livewire\Component;

class VisitHistory extends Component
{
    public $patient;

    protected $listeners = ['refreshVisits' => '$refresh'];

    public function mount(\App\Models\Patient $patient)
    {
        $this->patient = $patient;
    }

    public function render()
    {
        $appointments = $this->patient->appointments()->with(['clinic', 'appointmentType', 'specialty'])->get()->map(function($item) {
            $item->type = 'Appointment';
            $item->date = $item->start_at;
            return $item;
        });

        $history = $appointments->sortByDesc('date');

        return view('livewire.visit-history', [
            'history' => $history
        ]);
    }
}
