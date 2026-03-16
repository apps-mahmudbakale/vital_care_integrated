<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Consumables Database</h5>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-merge" style="width: 250px;">
                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                    <input type="text" class="form-control" wire:model.live="search" placeholder="Search consumables...">
                </div>
                <button wire:click="create" class="btn btn-primary btn-sm">
                    <i class="ti tabler-plus me-1"></i> Add Item
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive text-nowrap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Price</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="table-border-bottom-0">
                        @forelse($consumables as $consumable)
                            <tr>
                                <td>
                                    <span class="fw-medium">{{ $consumable->name }}</span>
                                    @if(!$consumable->is_active)
                                        <span class="badge bg-label-secondary ms-1">Inactive</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-label-info">{{ $consumable->category->name ?? 'Uncategorized' }}</span></td>
                                <td>
                                    <span class="badge {{ $consumable->stock_quantity <= $consumable->threshold ? 'bg-label-danger' : 'bg-label-success' }}">
                                        {{ $consumable->stock_quantity }}
                                    </span>
                                </td>
                                <td>{{ number_format($consumable->price, 2) }}</td>
                                <td class="text-end">
                                    <button wire:click="edit({{ $consumable->id }})" class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">No consumables found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="mt-4">
                {{ $consumables->links() }}
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div wire:ignore.self class="modal fade" id="consumableModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="consumableModalLabel">
                        {{ $editingId ? 'Edit Item' : 'Add Item' }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" wire:click="cancelEdit"></button>
                </div>
                <form wire:submit.prevent="save">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                                <input wire:model="name" type="text" id="name" class="form-control" placeholder="Enter consumable name">
                                @error('name') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>
                            
                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                <select wire:model="category_id" id="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="is_active" class="form-label">Status</label>
                                <select wire:model="is_active" id="is_active" class="form-select">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                @error('is_active') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="price" class="form-label">Price <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ config('app.currency', '₦') }}</span>
                                    <input wire:model="price" type="number" id="price" step="0.01" class="form-control" placeholder="0.00">
                                </div>
                                @error('price') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="threshold" class="form-label">Low Stock Threshold</label>
                                <input wire:model="threshold" type="number" id="threshold" class="form-control" placeholder="10">
                                @error('threshold') <span class="text-danger">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal" wire:click="cancelEdit">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @script
    <script>
        $wire.on('show-consumable-modal', () => {
            var myModal = new bootstrap.Modal(document.getElementById('consumableModal'));
            myModal.show();
        });

        $wire.on('hide-consumable-modal', () => {
            var myModalEl = document.getElementById('consumableModal');
            var modal = bootstrap.Modal.getInstance(myModalEl);
            if (modal) {
                modal.hide();
            }
        });
    </script>
    @endscript
</div>
