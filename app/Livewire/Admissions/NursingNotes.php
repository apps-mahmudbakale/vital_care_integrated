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

    protected $listeners = ['refreshNursingNotes'];

    public function addNote()
    {
        $this->validate();

        NursingNote::create([
            'admission_id' => $this->admission->id,
            'user_id' => auth()->id(),
            'note' => $this->note,
        ]);

        $this->reset('note');
        $this->admission->load('nursingNotes.user');
        session()->flash('success', 'Note added successfully.');
    }

    public function deleteNote($noteId)
    {
        $note = NursingNote::find($noteId);
        if ($note->user_id === auth()->id() || auth()->user()->hasRole('Admin')) {
            $note->delete();
            $this->admission->load('nursingNotes.user');
        }
    }

    public function refreshNursingNotes()
    {
        $this->admission->load('nursingNotes.user');
    }

    public function render()
    {
        return view('livewire.admissions.nursing-notes');
    }
}
