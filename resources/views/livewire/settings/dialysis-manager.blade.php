<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="ti tabler-droplet me-2"></i>Dialysis Types</h5>
        <button class="btn btn-primary btn-sm" wire:click="openCreate">
            <i class="ti tabler-plus me-1"></i> Add Type
        </button>
    </div>

    @if($showForm)
    <div class="card-body border-bottom bg-light">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Name <span class="text-danger">*</span></label>
                <input type="text" wire:model="name" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Hemodialysis">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Price (₦) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" wire:model="price" class="form-control @error('price') is-invalid @enderror" placeholder="0.00">
                @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label">Reg. Fee (₦)</label>
                <input type="number" step="0.01" wire:model="registrationFee" class="form-control @error('registrationFee') is-invalid @enderror" placeholder="0.00">
                @error('registrationFee') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Description</label>
                <input type="text" wire:model="description" class="form-control" placeholder="Optional description">
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary btn-sm" wire:click="save">
                    <i class="ti tabler-check me-1"></i> {{ $editingId ? 'Update' : 'Save' }}
                </button>
                <button class="btn btn-label-secondary btn-sm" wire:click="cancel">Cancel</button>
            </div>
        </div>
    </div>
    @endif

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Name</th>
                        <th>Price (₦)</th>
                        <th>Reg. Fee (₦)</th>
                        <th>Description</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dialysisList as $item)
                    <tr>
                        <td>{{ $item['name'] }}</td>
                        <td>₦{{ number_format($item['price'], 2) }}</td>
                        <td>₦{{ number_format($item['registration_fee'] ?? 0, 2) }}</td>
                        <td>{{ $item['description'] ?? '—' }}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-icon btn-label-primary" wire:click="edit({{ $item['id'] }})">
                                <i class="ti tabler-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-icon btn-label-danger" wire:click="delete({{ $item['id'] }})"
                                onclick="return confirm('Delete this dialysis type?')">
                                <i class="ti tabler-trash"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No dialysis types added yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
