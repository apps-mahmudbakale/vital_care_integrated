<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Wards</h5>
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
                                <i class="ti tabler-plus me-1"></i> Add Ward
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
                               onclick="event.preventDefault(); alert('Columns: ward_name, location, description, nursing_charge, bed_name, bed_price, bed_status\n\nTip: Repeat ward_name on each bed row.\nWard info only needed on the first row of each ward.\nLeave bed_name blank for a ward-only row.')">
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
                    <span class="spinner-border spinner-border-sm"></span> Importing wards &amp; beds…
                </div>
            </div>
        @elseif(($importSummary['wards_created'] ?? 0) || ($importSummary['wards_updated'] ?? 0) || ($importSummary['beds_created'] ?? 0) || ($importSummary['beds_updated'] ?? 0) || count($importSummary['failures'] ?? []))
            <div class="card-body py-2">
                <div class="alert alert-success mb-1 py-2">
                    Import complete —
                    <strong>{{ $importSummary['wards_created'] ?? 0 }}</strong> ward(s) created,
                    {{ $importSummary['wards_updated'] ?? 0 }} updated
                    @if(($importSummary['beds_created'] ?? 0) + ($importSummary['beds_updated'] ?? 0) > 0)
                        &bull; <strong>{{ $importSummary['beds_created'] ?? 0 }}</strong> bed(s) created,
                        {{ $importSummary['beds_updated'] ?? 0 }} updated
                    @endif.
                    <button type="button" class="btn-close float-end"
                            wire:click="$set('importSummary',{'wards_created':0,'wards_updated':0,'beds_created':0,'beds_updated':0,'failures':[]})">
                    </button>
                </div>
                @foreach($importSummary['failures'] ?? [] as $f)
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
                            <th>Location</th>
                            <th>Nursing Charge / night</th>
                            <th>Beds</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($wards as $ward)
                            <tr>
                                <td class="fw-medium text-heading">{{ $ward->name }}</td>
                                <td>{{ $ward->location ?? '—' }}</td>
                                <td>₦{{ number_format($ward->nursing_charge, 2) }}</td>
                                <td><span class="badge bg-label-secondary">{{ $ward->beds_count }}</span></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button wire:click="edit({{ $ward->id }})"
                                                class="btn btn-sm btn-icon btn-label-primary">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <button wire:click="confirmDelete({{ $ward->id }})"
                                                class="btn btn-sm btn-icon btn-label-danger"
                                                data-bs-toggle="modal" data-bs-target="#deleteWardModal">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No wards found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $wards->links() }}</div>
        </div>
    </div>

    {{-- Add / Edit Modal --}}
    <div wire:ignore.self class="modal fade" id="wardModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $editingId ? 'Edit' : 'Add' }} Ward</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                            wire:click="cancelEdit"></button>
                </div>
                <form wire:submit.prevent="save">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Ward Name <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   wire:model="name" placeholder="e.g. Male Surgical Ward">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text"
                                   class="form-control @error('location') is-invalid @enderror"
                                   wire:model="location" placeholder="e.g. Building B, 2nd Floor">
                            @error('location') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Daily Nursing Charge (₦)</label>
                            <div class="input-group">
                                <span class="input-group-text">₦</span>
                                <input type="number" step="0.01" min="0"
                                       class="form-control @error('nursing_charge') is-invalid @enderror"
                                       wire:model="nursing_charge" placeholder="0.00">
                            </div>
                            <div class="form-text">Charged per night for every patient in this ward.</div>
                            @error('nursing_charge') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      wire:model="description" rows="2"
                                      placeholder="Additional details…"></textarea>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
    <div wire:ignore.self class="modal fade" id="deleteWardModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Ward</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Delete this ward? All associated beds will also be deleted.</p>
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
            const wardModal = new bootstrap.Modal(document.getElementById('wardModal'));
            Livewire.on('show-ward-modal', () => wardModal.show());
            Livewire.on('hide-ward-modal',  () => wardModal.hide());
        });
    </script>
</div>
