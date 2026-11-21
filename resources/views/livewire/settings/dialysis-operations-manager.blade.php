<div class="row g-6">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="ti tabler-map-pin me-2"></i>Dialysis Stations</h5>
                @can('update-settings')
                <button class="btn btn-primary btn-sm" wire:click="openStationCreate">
                    <i class="ti tabler-plus me-1"></i> Add Station
                </button>
                @endcan
            </div>

            @if($showStationForm)
            <div class="card-body border-bottom bg-light">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" wire:model="stationForm.name" class="form-control @error('stationForm.name') is-invalid @enderror" placeholder="e.g. Station 1">
                        @error('stationForm.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Code</label>
                        <input type="text" wire:model="stationForm.code" class="form-control @error('stationForm.code') is-invalid @enderror" placeholder="Optional">
                        @error('stationForm.code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Capacity</label>
                        <input type="number" min="1" wire:model="stationForm.capacity" class="form-control @error('stationForm.capacity') is-invalid @enderror">
                        @error('stationForm.capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3 d-flex align-items-center">
                        <div class="form-check mt-4">
                            <input class="form-check-input" type="checkbox" wire:model="stationForm.active" id="station-active">
                            <label class="form-check-label" for="station-active">Active</label>
                        </div>
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn btn-primary btn-sm" wire:click="saveStation">
                            <i class="ti tabler-check me-1"></i> {{ $stationForm['id'] ? 'Update' : 'Save' }}
                        </button>
                        <button class="btn btn-label-secondary btn-sm" wire:click="cancelStation">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Name</th><th>Code</th><th>Capacity</th><th>Status</th>@can('update-settings')<th class="text-end">Actions</th>@endcan</tr>
                        </thead>
                        <tbody>
                            @forelse($stations as $station)
                            <tr>
                                <td>{{ $station['name'] }}</td>
                                <td>{{ $station['code'] ?? '—' }}</td>
                                <td>{{ $station['capacity'] }}</td>
                                <td><span class="badge bg-label-{{ $station['active'] ? 'success' : 'secondary' }}">{{ $station['active'] ? 'Active' : 'Inactive' }}</span></td>
                                @can('update-settings')
                                <td class="text-end">
                                    <button class="btn btn-sm btn-icon btn-label-primary" wire:click="editStation({{ $station['id'] }})" title="Edit">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon btn-label-danger" wire:click="deleteStation({{ $station['id'] }})"
                                        wire:confirm="Delete this station?" title="Delete">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </td>
                                @endcan
                            </tr>
                            @empty
                            <tr><td colspan="{{ auth()->user()?->can('update-settings') ? 5 : 4 }}" class="text-center text-muted py-4">No stations added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="ti tabler-heartbeat me-2"></i>Dialysis Machines</h5>
                @can('update-settings')
                <button class="btn btn-primary btn-sm" wire:click="openMachineCreate">
                    <i class="ti tabler-plus me-1"></i> Add Machine
                </button>
                @endcan
            </div>

            @if($showMachineForm)
            <div class="card-body border-bottom bg-light">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Serial No <span class="text-danger">*</span></label>
                        <input type="text" wire:model="machineForm.serial_no" class="form-control @error('machineForm.serial_no') is-invalid @enderror">
                        @error('machineForm.serial_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Description</label>
                        <input type="text" wire:model="machineForm.description" class="form-control" placeholder="Optional">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select wire:model="machineForm.status" class="form-select @error('machineForm.status') is-invalid @enderror">
                            @foreach(\App\Livewire\Settings\DialysisOperationsManager::MACHINE_STATUSES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('machineForm.status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn btn-primary btn-sm" wire:click="saveMachine">
                            <i class="ti tabler-check me-1"></i> {{ $machineForm['id'] ? 'Update' : 'Save' }}
                        </button>
                        <button class="btn btn-label-secondary btn-sm" wire:click="cancelMachine">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Serial No</th><th>Description</th><th>Status</th>@can('update-settings')<th class="text-end">Actions</th>@endcan</tr>
                        </thead>
                        <tbody>
                            @forelse($machines as $machine)
                            <tr>
                                <td>{{ $machine['serial_no'] }}</td>
                                <td>{{ $machine['description'] ?? '—' }}</td>
                                <td><span class="badge bg-label-{{ $machine['status'] === 'active' ? 'success' : ($machine['status'] === 'maintenance' ? 'warning' : 'danger') }}">{{ ucfirst(str_replace('_', ' ', $machine['status'])) }}</span></td>
                                @can('update-settings')
                                <td class="text-end">
                                    <button class="btn btn-sm btn-icon btn-label-primary" wire:click="editMachine({{ $machine['id'] }})" title="Edit">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon btn-label-danger" wire:click="deleteMachine({{ $machine['id'] }})"
                                        wire:confirm="Delete this machine?" title="Delete">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </td>
                                @endcan
                            </tr>
                            @empty
                            <tr><td colspan="{{ auth()->user()?->can('update-settings') ? 4 : 3 }}" class="text-center text-muted py-4">No machines added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="ti tabler-spray-can me-2"></i>Disinfection Types</h5>
                @can('update-settings')
                <button class="btn btn-primary btn-sm" wire:click="openTypeCreate">
                    <i class="ti tabler-plus me-1"></i> Add Type
                </button>
                @endcan
            </div>

            @if($showTypeForm)
            <div class="card-body border-bottom bg-light">
                <div class="row g-3 align-items-end">
                    <div class="col-md-5">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" wire:model="typeForm.name" class="form-control @error('typeForm.name') is-invalid @enderror" placeholder="e.g. Chemical disinfection">
                        @error('typeForm.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" wire:model="typeForm.active" id="type-active">
                            <label class="form-check-label" for="type-active">Active</label>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button class="btn btn-primary btn-sm" wire:click="saveType">
                            <i class="ti tabler-check me-1"></i> {{ $typeForm['id'] ? 'Update' : 'Save' }}
                        </button>
                        <button class="btn btn-label-secondary btn-sm" wire:click="cancelType">Cancel</button>
                    </div>
                </div>
            </div>
            @endif

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Name</th><th>Status</th>@can('update-settings')<th class="text-end">Actions</th>@endcan</tr>
                        </thead>
                        <tbody>
                            @forelse($disinfectionTypes as $type)
                            <tr>
                                <td>{{ $type['name'] }}</td>
                                <td><span class="badge bg-label-{{ $type['active'] ? 'success' : 'secondary' }}">{{ $type['active'] ? 'Active' : 'Inactive' }}</span></td>
                                @can('update-settings')
                                <td class="text-end">
                                    <button class="btn btn-sm btn-icon btn-label-primary" wire:click="editType({{ $type['id'] }})" title="Edit">
                                        <i class="ti tabler-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-icon btn-label-danger" wire:click="deleteType({{ $type['id'] }})"
                                        wire:confirm="Delete this disinfection type?" title="Delete">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </td>
                                @endcan
                            </tr>
                            @empty
                            <tr><td colspan="{{ auth()->user()?->can('update-settings') ? 3 : 2 }}" class="text-center text-muted py-4">No disinfection types added yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
