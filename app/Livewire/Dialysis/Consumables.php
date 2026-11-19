<?php

namespace App\Livewire\Dialysis;

use App\Models\Consumable;
use App\Models\ConsumableRequest;
use App\Models\DialysisConsumableUse;
use App\Models\DialysisSession;
use Illuminate\Support\Str;
use Livewire\Component;

class Consumables extends Component
{
    public DialysisSession $dialysisSession;

    public ?string $consumableId = '';
    public string $item = '';
    public int $quantity = 1;

    public function mount(DialysisSession $dialysisSession)
    {
        $this->dialysisSession = $dialysisSession;
    }

    public function addUse(): void
    {
        $this->authorize('update-dialysis');

        // Livewire keeps empty strings as strings, so normalise before the
        // `nullable|exists` rule or a free-text-only entry would fail.
        if ($this->consumableId === '') {
            $this->consumableId = null;
        }

        $this->validate([
            'consumableId' => ['nullable', 'exists:consumables,id'],
            'item' => ['required_without:consumableId', 'nullable', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'item.required_without' => 'Select a consumable or enter an item name.',
        ]);

        $request = null;

        if ($this->consumableId !== '') {
            $consumable = Consumable::findOrFail($this->consumableId);

            // A normal consumables request keeps stock decrement and billing in
            // the consumables module; we only add the session reference here.
            $request = ConsumableRequest::create([
                'patient_id' => $this->dialysisSession->patient_id,
                'consumable_id' => $consumable->id,
                'quantity' => $this->quantity,
                'status' => 'pending',
                'bill_ref' => 'CONS-' . strtoupper(Str::random(6)),
                'user_id' => auth()->id(),
                'branch_id' => $this->dialysisSession->branch_id,
                'dialysis_session_id' => $this->dialysisSession->id,
                'notes' => 'Dialysis session ' . $this->dialysisSession->session_no,
            ]);

            $itemName = $consumable->name;
        } else {
            $itemName = $this->item;
        }

        $this->dialysisSession->consumableUses()->create([
            'branch_id' => $this->dialysisSession->branch_id,
            'user_id' => auth()->id(),
            'consumable_request_id' => $request?->id,
            'item' => $itemName,
            'quantity' => $this->quantity,
            'status' => DialysisConsumableUse::STATUS_REQUESTED,
        ]);

        $this->reset(['consumableId', 'item']);
        $this->quantity = 1;
        $this->dispatch('notify', ['type' => 'success', 'message' => 'Consumable added to this session.']);
    }

    public function deleteUse(int $useId): void
    {
        $this->authorize('update-dialysis');

        $use = $this->dialysisSession->consumableUses()->findOrFail($useId);
        $request = $use->consumableRequest;

        // A request already handled by the store must not be silently removed.
        if ($request && $request->status !== 'pending') {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'This consumable is already being processed and cannot be removed.',
            ]);

            return;
        }

        $request?->delete();
        $use->delete();
    }

    public function render()
    {
        return view('livewire.dialysis.consumables', [
            'uses' => $this->dialysisSession->consumableUses()
                ->with('consumableRequest.consumable')
                ->orderBy('id')
                ->get(),
            'consumables' => Consumable::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
