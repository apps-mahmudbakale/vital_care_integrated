<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Antenatal Packages</h5>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-merge" style="width: 200px;">
                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                    <input type="text" class="form-control" wire:model.live="search" placeholder="Search...">
                </div>
                <select class="form-select" style="width: 140px;" wire:model.live="statusFilter">
                    <option value="">All statuses</option>
                    <option value="1">Active only</option>
                    <option value="0">Inactive only</option>
                </select>
                <div class="dropdown">
                    <button class="btn btn-icon btn-text-secondary rounded-pill dropdown-toggle hide-arrow" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti tabler-dots-vertical icon-md"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="javascript:void(0)" wire:click="create">
                            <i class="ti tabler-plus me-1"></i> Add Package
                        </a></li>
                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="location.reload()">
                            <i class="ti tabler-refresh me-1"></i> Refresh
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover border-top text-nowrap">
                    <thead>
                        <tr>
                            <th>Package Name</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Tariff</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($packages as $package)
                            @php $tariff = $tariffStatuses[$package->id] ?? null; @endphp
                            <tr>
                                <td class="fw-medium text-heading">{{ $package->name }}</td>
                                <td>{{ number_format($package->price, 2) }}</td>
                                <td>
                                    <span class="badge {{ $package->status ? 'bg-label-success' : 'bg-label-danger' }}">
                                        {{ $package->status ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    @if($tariff && $tariff['synced'])
                                        <span class="badge bg-label-success" title="{{ $tariff['detail'] }}">Synced</span>
                                    @else
                                        <span class="badge bg-label-warning" title="{{ $tariff['detail'] ?? '' }}">Needs sync</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button wire:click="manageItems({{ $package->id }})" class="btn btn-sm btn-icon btn-label-info" title="Manage Services">
                                            <i class="ti tabler-list-details"></i>
                                        </button>
                                        <button wire:click="toggleStatus({{ $package->id }})" class="btn btn-sm btn-icon {{ $package->status ? 'btn-label-warning' : 'btn-label-success' }}" title="{{ $package->status ? 'Disable' : 'Enable' }} package">
                                            <i class="ti tabler-{{ $package->status ? 'toggle-right' : 'toggle-left' }}"></i>
                                        </button>
                                        <button wire:click="syncTariff({{ $package->id }})" class="btn btn-sm btn-icon btn-label-secondary" title="Sync tariff">
                                            <i class="ti tabler-refresh"></i>
                                        </button>
                                        <button wire:click="edit({{ $package->id }})" class="btn btn-sm btn-icon btn-label-primary" title="Edit package">
                                            <i class="ti tabler-edit"></i>
                                        </button>
                                        <button wire:click="confirmDelete({{ $package->id }})" class="btn btn-sm btn-icon btn-label-danger" data-bs-toggle="modal" data-bs-target="#deleteAntenatalPackageModal" title="Delete package">
                                            <i class="ti tabler-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No antenatal packages found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $packages->links() }}
            </div>
        </div>
    </div>

    <!-- Manage Items Modal -->
    <div wire:ignore.self class="modal fade" id="packageItemsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Package Services</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @if($managingPackageId)
                        @livewire('settings.antenatal.antenatal-package-item-manager', ['package' => \App\Models\AntenatalPackage::find($managingPackageId)], key($managingPackageId))
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div wire:ignore.self class="modal fade" id="antenatalPackageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ $editingId ? 'Edit' : 'Add' }} Antenatal Package</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" wire:click="resetForm"></button>
                </div>
                <form wire:submit.prevent="save">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Package Name</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   wire:model="name" placeholder="e.g. Standard ANC Package">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Price</label>
                            <div class="input-group">
                                <span class="input-group-text">{{ config('app.currency', '₦') }}</span>
                                <input type="number" step="0.01" class="form-control @error('price') is-invalid @enderror"
                                       wire:model="price" placeholder="0.00">
                            </div>
                            @error('price') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description (Optional)</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" wire:model="description" rows="3"></textarea>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select @error('status') is-invalid @enderror" wire:model="status">
                                <option value="1">Active (available for enrolment)</option>
                                <option value="0">Inactive (hidden from enrolment)</option>
                            </select>
                            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal" wire:click="resetForm">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti tabler-{{ $editingId ? 'check' : 'plus' }} me-1"></i>
                            {{ $editingId ? 'Update' : 'Save' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div wire:ignore.self class="modal fade" id="deleteAntenatalPackageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Package</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this antenatal package?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" wire:click="delete" class="btn btn-danger" data-bs-dismiss="modal">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('livewire:init', () => {
            const antenatalPackageModal = new bootstrap.Modal(document.getElementById('antenatalPackageModal'));
            const packageItemsModal = new bootstrap.Modal(document.getElementById('packageItemsModal'));

            Livewire.on('show-package-modal', () => antenatalPackageModal.show());
            Livewire.on('hide-package-modal', () => antenatalPackageModal.hide());

            Livewire.on('show-items-modal', () => packageItemsModal.show());
            Livewire.on('hide-items-modal', () => packageItemsModal.hide());
        });
    </script>
</div>
