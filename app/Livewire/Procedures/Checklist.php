<?php

namespace App\Livewire\Procedures;

use Livewire\Component;
use App\Models\ProcedureOrder;
use App\Models\ProcedureChecklistItem;
use Illuminate\Support\Facades\Auth;

class Checklist extends Component
{
    public ProcedureOrder $procedureOrder;
    public $description = '';

    protected $rules = [
        'description' => 'required|string|max:500',
    ];

    public function mount(ProcedureOrder $procedureOrder)
    {
        $this->procedureOrder = $procedureOrder;
    }

    public function addItem()
    {
        $this->validate();

        $this->procedureOrder->checklistItems()->create([
            'description' => $this->description,
            'is_checked' => false,
        ]);

        $this->reset('description');
        session()->flash('message', 'Checklist item added successfully.');
    }

    public function toggleItem($itemId)
    {
        $item = ProcedureChecklistItem::where('procedure_order_id', $this->procedureOrder->id)->findOrFail($itemId);
        
        $item->is_checked = !$item->is_checked;
        if ($item->is_checked) {
            $item->checked_by_user_id = Auth::id();
            $item->checked_at = now();
        } else {
            $item->checked_by_user_id = null;
            $item->checked_at = null;
        }
        $item->save();
    }

    public function deleteItem($itemId)
    {
        $item = ProcedureChecklistItem::where('procedure_order_id', $this->procedureOrder->id)->findOrFail($itemId);
        $item->delete();
        session()->flash('message', 'Checklist item deleted successfully.');
    }

    public function render()
    {
        $items = $this->procedureOrder->checklistItems()->orderBy('id', 'asc')->get();
        return view('livewire.procedures.checklist', compact('items'));
    }
}
