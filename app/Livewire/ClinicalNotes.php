<?php

namespace App\Livewire;

use App\Models\ClinicalNote;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ClinicalNotes extends Component
{
    public Model $noteable;

    #[Validate('required|string|max:5000')]
    public string $content = '';

    public function mount(Model $noteable): void
    {
        abort_unless(method_exists($noteable, 'clinicalNotes'), 404);
        $this->noteable = $noteable;
    }

    public function addNote(): void
    {
        $this->validate();

        $this->noteable->clinicalNotes()->create([
            'user_id' => auth()->id(),
            'content' => $this->content,
        ]);

        $this->reset('content');
        $this->noteable->unsetRelation('clinicalNotes');
    }

    public function deleteNote(int $noteId): void
    {
        $note = $this->noteable->clinicalNotes()->whereKey($noteId)->firstOrFail();

        $user = auth()->user();
        abort_unless($note->user_id === $user->id || $user->hasRole('admin'), 403);

        $note->delete();
        $this->noteable->unsetRelation('clinicalNotes');
    }

    public function render()
    {
        $notes = $this->noteable->clinicalNotes()->with('user')->get();

        return view('livewire.clinical-notes', compact('notes'));
    }
}
