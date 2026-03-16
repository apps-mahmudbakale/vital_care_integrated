<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">New Consumable Request</h5>
            <button wire:click="addRow" class="btn btn-sm btn-primary">
                <i class="ti tabler-plus"></i> Add Item
            </button>
        </div>
        <div class="card-body">
            @if(session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit.prevent="save">
                @foreach($rows as $index => $row)
                    <div class="row g-3 align-items-end mb-3 pb-3 border-bottom">
                        <div class="col-md-5">
                            <label class="form-label">Consumable</label>
                            <select wire:model="rows.{{ $index }}.consumable_id" class="form-select">
                                <option value="">Select Consumable</option>
                                @foreach($consumables as $consumable)
                                    <option value="{{ $consumable->id }}">
                                        {{ $consumable->name }} (Stock: {{ $consumable->stock_quantity }})
                                    </option>
                                @endforeach
                            </select>
                            @error('rows.'.$index.'.consumable_id') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Quantity</label>
                            <input wire:model="rows.{{ $index }}.quantity" type="number" min="1" class="form-control">
                            @error('rows.'.$index.'.quantity') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Notes</label>
                            <input wire:model="rows.{{ $index }}.notes" type="text" class="form-control" placeholder="Optional notes">
                        </div>
                        <div class="col-md-1">
                            @if(count($rows) > 1)
                                <button type="button" wire:click="removeRow({{ $index }})" class="btn btn-icon btn-label-danger">
                                    <i class="ti tabler-trash"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
