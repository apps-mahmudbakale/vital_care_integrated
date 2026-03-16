<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Batches</h5>
            <button wire:click="create" class="btn btn-primary btn-sm">
                <i class="ti tabler-plus me-1"></i> Add Batch
            </button>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <input wire:model.live.debounce.300ms="search" type="text" class="form-control" placeholder="Search batches...">
            </div>

            <div class="table-responsive text-nowrap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Batch #</th>
                            <th>Item</th>
                            <th>Store</th>
                            <th>Qty</th>
                            <th>Expiry</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse($batches as $batch)
                            <tr>
                                <td>{{ $batch->batch_number }}</td>
                                <td>{{ $batch->consumable->name ?? 'N/A' }}</td>
                                <td>{{ $batch->store->name ?? 'N/A' }}</td>
                                <td>{{ $batch->quantity }}</td>
                                <td>{{ $batch->expiry_date }}</td>
                                <td class="text-end">
                                    <button wire:click="edit({{ $batch->id }})" class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <button wire:click="confirmDelete({{ $batch->id }})" class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect" data-bs-toggle="modal" data-bs-target="#deleteBatchModal">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">No batches found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $batches->links() }}
            </div>
        </div>
    </div>

    <!-- Batch Modal -->
    <div wire:ignore.self class="modal fade" id="batchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="batchModalLabel">
                        {{ $editingId ? 'Edit Batch' : 'Add Batches' }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit.prevent="save">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="store_id" class="form-label">Store</label>
                                <select wire:model="store_id" id="store_id" class="form-select">
                                    <option value="">Select Store</option>
                                    @foreach($stores as $store)
                                        <option value="{{ $store->id }}">{{ $store->name }}</option>
                                    @endforeach
                                </select>
                                @error('store_id') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="batch_number" class="form-label">Batch Number</label>
                                <input wire:model="batch_number" type="text" id="batch_number" class="form-control" placeholder="Enter batch number">
                                @error('batch_number') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <hr class="my-3">
                        <h6>Items</h6>

                        @foreach($items as $index => $item)
                            <div class="row align-items-end mb-3">
                                <div class="col-md-5">
                                    <label class="form-label">Item</label>
                                    <select wire:model="items.{{ $index }}.consumable_id" class="form-select">
                                        <option value="">Select Item</option>
                                        @foreach($consumables as $consumable)
                                            <option value="{{ $consumable->id }}">{{ $consumable->name }}</option>
                                        @endforeach
                                    </select>
                                    @error("items.{$index}.consumable_id") <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Quantity</label>
                                    <input wire:model="items.{{ $index }}.quantity" type="number" class="form-control" min="0">
                                    @error("items.{$index}.quantity") <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Expiry Date</label>
                                    <input wire:model="items.{{ $index }}.expiry_date" type="date" class="form-control">
                                    @error("items.{$index}.expiry_date") <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-1">
                                    @if(!$editingId)
                                        <button type="button" wire:click="removeItem({{ $index }})" class="btn btn-icon btn-label-danger">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @if(!$editingId)
                            <button type="button" wire:click="addItem" class="btn btn-sm btn-label-primary">
                                <i class="ti tabler-plus me-1"></i> Add Another Item
                            </button>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div wire:ignore.self class="modal fade" id="deleteBatchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this batch? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" wire:click="delete" class="btn btn-danger" data-bs-dismiss="modal">Delete</button>
                </div>
            </div>
        </div>
    </div>

    @script
    <script>
        $wire.on('show-batch-modal', () => {
            var myModal = new bootstrap.Modal(document.getElementById('batchModal'));
            myModal.show();
        });

        $wire.on('hide-batch-modal', () => {
            var myModalEl = document.getElementById('batchModal');
            var modal = bootstrap.Modal.getInstance(myModalEl);
            if (modal) {
                modal.hide();
            }
        });
    </script>
    @endscript
</div>
