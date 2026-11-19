<?php

namespace App\Livewire\Dialysis;

use App\Models\DialysisSession;
use Livewire\Component;

class Checklist extends Component
{
    public DialysisSession $dialysisSession;
    public string $description = '';

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
    }

    public function addItem(): void
    {
        $this->authorize('update-dialysis');

        $this->validate([
            'description' => ['required', 'string', 'max:255'],
        ]);

        $this->dialysisSession->checklistItems()->create([
            'branch_id' => $this->dialysisSession->branch_id,
            'user_id' => auth()->id(),
            'description' => $this->description,
        ]);

        $this->reset('description');
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Checklist item added.']);
    }

    public function toggleItem(int $itemId): void
    {
        $this->authorize('update-dialysis');

        $item = $this->dialysisSession->checklistItems()->findOrFail($itemId);
        $item->is_done = !$item->is_done;
        $item->done_by_id = $item->is_done ? auth()->id() : null;
        $item->done_at = $item->is_done ? now() : null;
        $item->save();
    }

    public function deleteItem(int $itemId): void
    {
        $this->authorize('update-dialysis');

        $this->dialysisSession->checklistItems()->findOrFail($itemId)->delete();
    }

    public function render()
    {
        return view('livewire.dialysis.checklist', [
            'items' => $this->dialysisSession->checklistItems()
                ->with('doneBy')
                ->orderBy('id')
                ->get(),
        ]);
    }
}
