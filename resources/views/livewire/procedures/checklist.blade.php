<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Procedure Checklist</h5>
        </div>
        <div class="card-body">
            @if (session()->has('message'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('message') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form wire:submit.prevent="addItem" class="mb-4">
                <div class="input-group">
                    <input type="text" class="form-control @error('description') is-invalid @enderror" placeholder="Add new checklist item..." wire:model="description">
                    <button class="btn btn-primary" type="submit">
                        <i class="ti tabler-plus me-1"></i> Add Item
                    </button>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </form>

            @if($items->count() > 0)
                <ul class="list-group">
                    @foreach($items as $item)
                        <li class="list-group-item d-flex justify-content-between align-items-center {{ $item->is_checked ? 'bg-label-success' : '' }}">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="item_{{ $item->id }}" wire:click="toggleItem({{ $item->id }})" {{ $item->is_checked ? 'checked' : '' }}>
                                <label class="form-check-label {{ $item->is_checked ? 'text-decoration-line-through text-muted' : '' }}" for="item_{{ $item->id }}">
                                    {{ $item->description }}
                                </label>
                                @if($item->is_checked && $item->checkedByUser)
                                    <div class="text-xs text-muted mt-1">
                                        Checked by {{ $item->checkedByUser->name }} at {{ $item->checked_at->format('d M Y H:i') }}
                                    </div>
                                @endif
                            </div>
                            <button class="btn btn-sm btn-icon btn-text-danger rounded-pill" wire:click="deleteItem({{ $item->id }})" title="Delete Item">
                                <i class="ti tabler-trash icon-sm"></i>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="text-center text-muted my-4">
                    <i class="ti tabler-checkup-list icon-xl mb-2"></i>
                    <p>No checklist items added yet.</p>
                </div>
            @endif
        </div>
    </div>
</div>
