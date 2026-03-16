<?php

namespace App\Livewire;

use App\Models\ConsumableRequest;
use Livewire\Component;
use Livewire\WithPagination;

class ConsumableRequests extends Component
{
    use WithPagination;

    public $search = '';
    public $status = '';
    public $patientId = '';

    public function render()
    {
        $requests = ConsumableRequest::with(['patient.user', 'consumable', 'user', 'store'])
            ->when($this->search, function($q) {
                $q->whereHas('patient.user', function($sq) {
                    $sq->where('firstname', 'like', '%' . $this->search . '%')
                       ->orWhere('lastname', 'like', '%' . $this->search . '%');
                })->orWhereHas('consumable', function($sq) {
                    $sq->where('name', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->status, function($q) {
                $q->where('status', $this->status);
            })
            ->when($this->patientId, function($q) {
                $q->where('patient_id', $this->patientId);
            })
            ->latest()
            ->paginate(20);

        return view('livewire.consumable-requests', compact('requests'));
    }
}
