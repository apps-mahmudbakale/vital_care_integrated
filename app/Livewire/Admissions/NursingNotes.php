<?php

namespace App\Livewire\Admissions;

use App\Models\Admission;
use App\Models\NursingNote;
use Livewire\Component;

class NursingNotes extends Component
{
    public Admission $admission;
    public $note;

    protected $rules = [
        'note' => 'required|string',
    ];

    public function addNote()
    {
        $this->validate();

        NursingNote::create([
            'admission_id' => $this->admission->id,
            'user_id' => auth()->id(),
            'note' => $this->note,
        ]);

        $this->note = '';
        $this->admission->load('nursingNotes.user');
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Note added successfully.']);
    }

    public function deleteNote($noteId)
    {
        $note = NursingNote::find($noteId);
        if ($note->user_id === auth()->id() || auth()->user()->hasRole('Admin')) {
            $note->delete();
            $this->admission->load('nursingNotes.user');
        }
    }

    public function render()
    {
        return view('livewire.admissions.nursing-notes');
    }
}
