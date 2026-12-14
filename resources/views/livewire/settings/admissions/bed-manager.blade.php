<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Beds</h5>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-merge" style="width: 200px;">
                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                    <input type="text" class="form-control" wire:model.live="search" placeholder="Search...">
                </div>
                <div class="dropdown">
                    <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti tabler-dots-vertical icon-md"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="javascript:void(0)" wire:click="create">
                                <i class="ti tabler-plus me-1"></i> Add Bed
                            </a>
                        </li>
                        <li>
                            <label class="dropdown-item cursor-pointer mb-0">
                                <i class="ti tabler-upload me-1"></i> Import from Excel
                                <input type="file" wire:model="excelFile" accept=".xlsx,.xls,.csv" class="d-none">
                            </label>
                        </li>
                        <li>
                            <a class="dropdown-item text-muted small" href="#"
                               onclick="event.preventDefault(); alert('Columns: name, ward, price, status\nStatus values: available | occupied | maintenance')">
                                <i class="ti tabler-info-circle me-1"></i> Import format
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Import progress --}}
        @if($isImporting)
            <div class="card-body py-2">
                <div class="alert alert-info mb-0 d-flex align-items-center gap-2">
                    <span class="spinner-border spinner-border-sm"></span> Importing beds…
                </div>
            </div>
        @elseif($importSummary['created'] || $importSummary['updated'] || count($importSummary['failures']))
            <div class="card-body py-2">
                <div class="alert alert-success mb-1 py-2">
                    Import complete — {{ $importSummary['created'] }} created,
                    {{ $importSummary['updated'] }} updated
                    @if($importSummary['wards_created'])
                        , {{ $importSummary['wards_created'] }} ward(s) auto-created
                    @endif.
                    <button type="button" class="btn-close float-end"
                            wire:click="$set('importSummary', ['created'=>0,'updated'=>0,'wards_created'=>0,'failures'=>[]])"></button>
                </div>
                @foreach($importSummary['failures'] as $f)
                    <div class="alert alert-warning py-1 mb-1 small">Row {{ $f['row'] }}: {{ $f['reason'] }}</div>
                @endforeach
            </div>
        @endif

        @if($excelFile && !$isImporting)
            <div class="card-body py-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted">{{ $excelFile->getClientOriginalName() }}</span>
                    <button wire:click="importExcel" class="btn btn-sm btn-primary"
                            wire:loading.attr="disabled">
                        <span wire:loading wire:target="importExcel" class="spinner-border spinner-border-sm me-1"></span>
                        Upload & Import
                    </button>
                    <button wire:click="$set('excelFile', null)" class="btn btn-sm btn-label-secondary">Cancel</button>
                </div>
            </div>
        @endif

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover border-top text-nowrap">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Ward</th>
                            <th>Price / day</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($beds as $bed)
                            <tr>
                                <td class="fw-medium text-heading">{{ $bed->name }}</td>
                                <td>{{ $bed->ward->name }}</td>
                                <td>₦{{ number_format($bed->price, 2) }}</td>
                                <td>
                                    <span class="badge @if($bed->status === 'available') bg-label-success
                                                        @elseif($bed->status === 'occupied') bg-label-danger
                                                        @else bg-label-warning @endif">
                                        {{ ucfirst($bed->status) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button wire:click="edit({{ $bed->id }})"
                                                class="btn btn-sm btn-icon btn-label-primary">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <button wire:click="confirmDelete({{ $bed->id }})"
                                                class="btn btn-sm btn-icon btn-label-danger"
                                                data-bs-toggle="modal" data-bs-target="#deleteBedModal">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No beds found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $beds->links() }}</div>
        </div>
    </div>

    {{-- Add / Edit Modal --}}
    <div wire:ignore.self class="modal fade" id="bedModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $editingId ? 'Edit' : 'Add' }} Bed</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                            wire:click="cancelEdit"></button>
                </div>
                <form wire:submit.prevent="save">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Ward <span class="text-danger">*</span></label>
                            <select class="form-select @error('ward_id') is-invalid @enderror"
                                    wire:model="ward_id">
                                <option value="">Select Ward</option>
                                @foreach($wards as $ward)
                                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                                @endforeach
                            </select>
                            @error('ward_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bed Name / Number <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   wire:model="name" placeholder="e.g. Bed 01">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Price per Day <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">₦</span>
                                <input type="number" step="0.01" min="0"
                                       class="form-control @error('price') is-invalid @enderror"
                                       wire:model="price" placeholder="0.00">
                            </div>
                            @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Status</label>
                            <select class="form-select @error('status') is-invalid @enderror"
                                    wire:model="status">
                                <option value="available">Available</option>
                                <option value="occupied">Occupied</option>
                                <option value="maintenance">Maintenance</option>
                            </select>
                            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary"
                                data-bs-dismiss="modal" wire:click="cancelEdit">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti tabler-{{ $editingId ? 'check' : 'plus' }} me-1"></i>
                            {{ $editingId ? 'Update' : 'Save' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div wire:ignore.self class="modal fade" id="deleteBedModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Bed</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Delete this bed? This cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" wire:click="delete" class="btn btn-danger"
                            data-bs-dismiss="modal">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('livewire:init', () => {
            const bedModal = new bootstrap.Modal(document.getElementById('bedModal'));
            Livewire.on('show-bed-modal', () => bedModal.show());
            Livewire.on('hide-bed-modal',  () => bedModal.hide());
        });
    </script>
</div>
