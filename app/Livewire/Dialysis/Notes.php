<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisNote;
use App\Models\DialysisSession;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Notes extends Component
{
    public DialysisSession $dialysisSession;
    public string $note = '';

    protected $rules = [
        'note' => 'required|string',
    ];

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
    }

    public function addNote()
    {
        $this->validate();

        $this->dialysisSession->dialysisNotes()->create([
            'user_id' => Auth::id(),
            'note'    => $this->note,
        ]);

        $this->reset('note');
        session()->flash('message', 'Note added successfully.');
    }

    public function deleteNote(int $noteId)
    {
        $note = DialysisNote::where('dialysis_session_id', $this->dialysisSession->id)->findOrFail($noteId);

        if ($note->user_id !== Auth::id()) {
            session()->flash('error', 'You can only delete your own notes.');
            return;
        }

        $note->delete();
        session()->flash('message', 'Note deleted.');
    }

    public function render()
    {
        $notes = $this->dialysisSession->dialysisNotes()->with('user')->latest()->get();
        return view('livewire.dialysis.notes', compact('notes'));
    }
}
