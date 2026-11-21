<div>
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Report catalog</h6>
            @can('update-settings')
            <button class="btn btn-primary btn-sm" wire:click="openForm">
                <i class="ti tabler-plus me-1"></i> Add category
            </button>
            @endcan
        </div>
        <div class="card-body">
            @if($showForm)
            <div class="border rounded p-3 mb-3 bg-light">
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small">Name</label>
                        <input type="text" class="form-control form-control-sm" wire:model="name">
                        @error('name') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Description</label>
                        <input type="text" class="form-control form-control-sm" wire:model="description">
                        @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small">Price</label>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm" wire:model="price">
                        @error('price') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" wire:model="active" id="mrc-active">
                            <label class="form-check-label small" for="mrc-active">Active</label>
                        </div>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn btn-primary btn-sm" wire:click="save">Save</button>
                        <button class="btn btn-label-secondary btn-sm" wire:click="$set('showForm', false)">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Name</th><th>Description</th><th>Price</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse($categories as $category)
                        <tr>
                            <td>{{ $category->name }}</td>
                            <td>{{ $category->description ?? '—' }}</td>
                            <td>{{ number_format((float) $category->price, 2) }}</td>
                            <td>
                                <span class="badge {{ $category->active ? 'bg-label-success' : 'bg-label-secondary' }}">
                                    {{ $category->active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @can('update-settings')
                                    <button class="btn btn-label-primary" wire:click="edit({{ $category->id }})">Edit</button>
                                    <button class="btn btn-label-secondary" wire:click="toggle({{ $category->id }})">
                                        {{ $category->active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                    @endcan
                                    @can('delete-settings')
                                    <button class="btn btn-label-danger" wire:click="delete({{ $category->id }})"
                                            onclick="confirm('Remove this category?') || event.stopImmediatePropagation()">Delete</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No categories configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $categories->links() }}
        </div>
    </div>
</div>
