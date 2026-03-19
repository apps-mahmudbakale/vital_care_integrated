<?php

namespace App\Livewire;

use App\Models\Dialysis;
use App\Models\DialysisSession;
use App\Models\Patient;
use Livewire\Component;
use Livewire\WithPagination;

class DialysisSessions extends Component
{
    use WithPagination;

    public $status = 'scheduled';
    public $patientId = '';

    // New session form
    public $newPatientId = '';
    public $newDialysisId = '';
    public $newScheduledAt = '';
    public $newNotes = '';
    public $showNewForm = false;

    protected $queryString = ['status'];

    public function updatingStatus()
    {
        $this->resetPage();
    }

    public function openNewForm()
    {
        $this->reset(['newPatientId', 'newDialysisId', 'newScheduledAt', 'newNotes']);
        $this->showNewForm = true;
    }

    public function submitNewSession()
    {
        $this->validate([
            'newPatientId'   => 'required|exists:patients,id',
            'newDialysisId'  => 'required|exists:dialysis,id',
            'newScheduledAt' => 'required|date',
        ]);

        $dialysis = Dialysis::findOrFail($this->newDialysisId);

        DialysisSession::create([
            'patient_id'    => $this->newPatientId,
            'dialysis_id'   => $this->newDialysisId,
            'user_id'       => auth()->id(),
            'scheduled_at'  => $this->newScheduledAt,
            'status'        => 'scheduled',
            'notes'         => $this->newNotes,
            'amount_billed' => $dialysis->price,
        ]);

        $this->reset(['newPatientId', 'newDialysisId', 'newScheduledAt', 'newNotes', 'showNewForm']);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Dialysis session scheduled.']);
    }

    public function updateStatus($id, $newStatus)
    {
        $session = DialysisSession::findOrFail($id);
        $data = ['status' => $newStatus];

        if ($newStatus === 'in_progress' && !$session->started_at) {
            $data['started_at'] = now();
        }
        if ($newStatus === 'completed' && !$session->ended_at) {
            $data['ended_at'] = now();
        }

        $session->update($data);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Session status updated.']);
    }

    public function cancel($id)
    {
        DialysisSession::findOrFail($id)->update(['status' => 'cancelled']);
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Session cancelled.']);
    }

    public function render()
    {
        $query = DialysisSession::with(['patient.user', 'dialysis', 'user'])
            ->where('status', $this->status)
            ->when($this->patientId, fn($q) => $q->where('patient_id', $this->patientId))
            ->orderBy('scheduled_at', 'desc');

        return view('livewire.dialysis-sessions', [
            'sessions'  => $query->paginate(15),
            'patients'  => Patient::with('user')->orderBy('hospital_no')->get(),
            'dialysisList' => Dialysis::orderBy('name')->get(),
        ]);
    }
}
