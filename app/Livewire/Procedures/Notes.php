<?php

namespace App\Livewire\Procedures;

use Livewire\Component;
use App\Models\ProcedureOrder;
use App\Models\ProcedureNote;
use Illuminate\Support\Facades\Auth;

class Notes extends Component
{
    public ProcedureOrder $procedureOrder;
    public $note = '';

    protected $rules = [
        'note' => 'required|string',
    ];

    public function mount(ProcedureOrder $procedureOrder)
    {
        $this->procedureOrder = $procedureOrder;
    }

    public function addNote()
    {
        $this->validate();

        $this->procedureOrder->procedureNotes()->create([
            'user_id' => Auth::id(),
            'note' => $this->note,
        ]);

        $this->reset('note');
        session()->flash('message', 'Note added successfully.');
    }

    public function deleteNote($noteId)
    {
        $note = ProcedureNote::where('procedure_order_id', $this->procedureOrder->id)->findOrFail($noteId);
        
        // Optional: Add authorization check here
        if ($note->user_id !== Auth::id()) {
            session()->flash('error', 'You can only delete your own notes.');
            return;
        }

        $note->delete();
        session()->flash('message', 'Note deleted successfully.');
    }

    public function render()
    {
        $notes = $this->procedureOrder->procedureNotes()->with('user')->latest()->get();
        return view('livewire.procedures.notes', compact('notes'));
    }
}
