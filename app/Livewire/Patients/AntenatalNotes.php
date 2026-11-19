<?php

namespace App\Livewire\Patients;

use App\Models\AntenatalEnrollment;
use App\Models\AntenatalNote;
use Livewire\Component;

class AntenatalNotes extends Component
{
    public AntenatalEnrollment $enrollment;
    public $note = '';

    protected $rules = [
        'note' => 'required|string',
    ];

    public function mount(AntenatalEnrollment $enrollment)
    {
        $this->enrollment = $enrollment;
    }

    public function addNote()
    {
        $this->validate();

        $this->enrollment->notes()->create([
            'user_id' => auth()->id(),
            'note' => $this->note,
        ]);

        $this->reset('note');
        session()->flash('success', 'Note added successfully.');
    }

    public function deleteNote($noteId)
    {
        $note = $this->enrollment->notes()->whereKey($noteId)->firstOrFail();

        if ($note->user_id === auth()->id() || auth()->user()?->hasRole('Admin')) {
            $note->delete();
            session()->flash('success', 'Note deleted successfully.');
        }
    }

    public function render()
    {
        return view('livewire.patients.antenatal-notes', [
            'notes' => $this->enrollment->notes()->with('user')->latest()->get()
        ]);
    }
}
