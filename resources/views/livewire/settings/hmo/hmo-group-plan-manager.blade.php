<div>
    {{-- ======== CARD 1: HMO GROUPS (Full Width) ======== --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="card-title mb-0">HMO Groups</h5>
                    <button wire:click="createGroup" class="btn btn-primary btn-sm">
                        <i class="ti tabler-plus me-1"></i> Add Group
                    </button>
                </div>
                <div class="card-body pt-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <input wire:model.live.debounce.300ms="groupSearch"
                               type="text" class="form-control form-control-sm"
                               placeholder="Search groups..." style="max-width:300px;">
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th class="text-center">Plans Count</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($groups as $group)
                                    <tr class="{{ $selectedGroupId == $group->id ? 'table-primary shadow-sm' : '' }}" 
                                        style="cursor: pointer; transition: 0.2s;" 
                                        wire:click="selectGroup({{ $group->id }}, '{{ addslashes($group->name) }}')">
                                        <td class="fw-bold">{{ $group->name }}</td>
                                        <td>{{ $group->phone ?: '—' }}</td>
                                        <td>{{ $group->email ?: '—' }}</td>
                                        <td class="text-center">
                                            <span class="badge bg-label-info">{{ $group->plans_count }}</span>
                                        </td>
                                        <td class="text-end" wire:click.stop>
                                            <div class="d-flex justify-content-end gap-1">
                                                <button wire:click="editGroup({{ $group->id }})" class="btn btn-sm btn-icon btn-label-info" title="Edit">
                                                    <i class="ti tabler-edit"></i>
                                                </button>
                                                <button onclick="confirm('Delete group and all its plans?') || event.stopImmediatePropagation()"
                                                        wire:click="deleteGroup({{ $group->id }})"
                                                        class="btn btn-sm btn-icon btn-label-danger" title="Delete">
                                                    <i class="ti tabler-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No groups found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        {{ $groups->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ======== CARD 2: HMO PLANS (Full Width, stacked below) ======== --}}
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="card-title mb-0">
                        @if($selectedGroupId)
                            Manage Plans for <span class="text-primary">{{ $selectedGroupName }}</span>
                        @else
                            HMO Plans
                        @endif
                    </h5>
                    <div class="d-flex gap-2">
                        @if($selectedGroupId)
                            <button type="button" class="btn btn-label-info btn-sm" wire:click="prepareAddService">
                                <i class="ti tabler-settings-plus me-1"></i> Add Service
                            </button>
                            <button wire:click="createPlan" class="btn btn-primary btn-sm">
                                <i class="ti tabler-plus me-1"></i> Add Plan
                            </button>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-4">
                    @if($selectedGroupId)
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Plan Name</th>
                                        <th>Enrollment</th>
                                        <th>Signup</th>
                                        <th>Max Size</th>
                                        <th class="text-center">Insurance</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($plans as $plan)
                                        <tr>
                                            <td class="fw-bold">{{ $plan->name }}</td>
                                            <td>{{ number_format((float)($plan->enrollment_amount ?? 0), 0) }}</td>
                                            <td>{{ number_format((float)($plan->signup_amount ?? 0), 0) }}</td>
                                            <td>{{ $plan->max_no ?: 'Unlimited' }}</td>
                                            <td class="text-center">
                                                @if($plan->is_insurance)
                                                    <span class="badge bg-label-success">Yes</span>
                                                @else
                                                    <span class="badge bg-label-secondary">No</span>
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <div class="btn-group btn-group-sm">
                                                    <button wire:click="openPricingModal({{ $plan->id }})" class="btn btn-label-success" title="Set Prices">
                                                        <i class="ti tabler-currency-dollar me-1"></i> Prices
                                                    </button>
                                                    <button type="button" class="btn btn-label-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                                        <span class="visually-hidden">Options</span>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end shadow">
                                                        <h6 class="dropdown-header">Bulk Management</h6>
                                                        <li><a class="dropdown-item" href="#" wire:click.prevent="exportAllTemplate({{ $plan->id }})"><i class="ti tabler-download me-2"></i> Export All Services</a></li>
                                                        <li><a class="dropdown-item" href="#" wire:click.prevent="openPricingModal({{ $plan->id }})"><i class="ti tabler-upload me-2"></i> Bulk Import Services</a></li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li><a class="dropdown-item" href="#" wire:click.prevent="editPlan({{ $plan->id }})"><i class="ti tabler-edit me-2"></i> Edit Plan</a></li>
                                                        <li><a class="dropdown-item text-danger" href="#" onclick="confirm('Delete plan?') || event.stopImmediatePropagation()" wire:click.prevent="deletePlan({{ $plan->id }})"><i class="ti tabler-trash me-2"></i> Delete Plan</a></li>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">No plans found for this group.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            {{ $plans->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="ti tabler-click d-block mb-3 icon-xl text-light" style="font-size: 3.5rem;"></i>
                            <h5 class="text-muted">Select an HMO Group above to manage its plans</h5>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ======== PRICING MODAL ======== --}}
    <div wire:ignore.self class="modal fade" id="hmoPricingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title">
                        Set Custom Prices: <span class="text-primary">{{ $currentPricingPlanName }}</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="row g-0 h-100">
                        {{-- Modal Sidebar (Categories) --}}
                        <div class="col-md-3 border-end bg-light">
                            <div class="list-group list-group-flush">
                                <button type="button" wire:click="setPricingTab('laboratory')" class="list-group-item list-group-item-action {{ $activePricingTab == 'laboratory' ? 'active shadow-sm' : '' }}">
                                    <i class="ti tabler-flask me-2"></i> Laboratory
                                </button>
                                <button type="button" wire:click="setPricingTab('pharmacy')" class="list-group-item list-group-item-action {{ $activePricingTab == 'pharmacy' ? 'active shadow-sm' : '' }}">
                                    <i class="ti tabler-pill me-2"></i> Pharmacy
                                </button>
                                <button type="button" wire:click="setPricingTab('radiology')" class="list-group-item list-group-item-action {{ $activePricingTab == 'radiology' ? 'active shadow-sm' : '' }}">
                                    <i class="ti tabler-microscope me-2"></i> Radiology
                                </button>
                                <button type="button" wire:click="setPricingTab('procedure')" class="list-group-item list-group-item-action {{ $activePricingTab == 'procedure' ? 'active shadow-sm' : '' }}">
                                    <i class="ti tabler-scissors me-2"></i> Procedures
                                </button>
                                <button type="button" wire:click="setPricingTab('consumable')" class="list-group-item list-group-item-action {{ $activePricingTab == 'consumable' ? 'active shadow-sm' : '' }}">
                                    <i class="ti tabler-box me-2"></i> Consumables
                                </button>
                                <button type="button" wire:click="setPricingTab('dialysis')" class="list-group-item list-group-item-action {{ $activePricingTab == 'dialysis' ? 'active shadow-sm' : '' }}">
                                    <i class="ti tabler-activity me-2"></i> Dialysis
                                </button>
                            </div>
                            <div class="p-4 border-top">
                                <h6 class="small fw-bold text-uppercase text-muted mb-3">Bulk System (All Services)</h6>
                                <label class="btn btn-label-primary btn-sm w-100 mb-2" style="cursor: pointer;">
                                    <i class="ti tabler-table-export me-1"></i> Upload Bulk CSV
                                    <input type="file" wire:model="csvFile" class="d-none" accept=".csv">
                                </label>
                                @if($csvFile)
                                    <div class="card card-body p-2 border-primary bg-label-primary">
                                        <div class="small text-truncate mb-2 fw-bold text-primary">{{ $csvFile->getClientOriginalName() }}</div>
                                        <button class="btn btn-xs btn-primary w-100" wire:click="importPrices({{ $currentPricingPlanId }})">
                                            Confirm Bulk Import
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                        {{-- Modal Content (Services) --}}
                        <div class="col-md-9 pt-3 px-3">
                            <div class="table-responsive" style="max-height: 550px;">
                                <table class="table table-sm table-hover border-top">
                                    <thead class="sticky-top bg-white">
                                        <tr>
                                            <th>Service Name</th>
                                            <th class="text-end" style="width: 150px;">Default Price</th>
                                            <th class="text-end" style="width: 150px;">HMO Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if(isset($categoryServices[$activePricingTab]))
                                            @foreach($categoryServices[$activePricingTab] as $service)
                                                <tr>
                                                    <td>{{ $service->name }}</td>
                                                    <td class="text-end text-muted">{{ number_format((float)($service->price ?? $service->selling_price ?? 0), 0) }}</td>
                                                    <td class="text-end">
                                                        <input type="number" 
                                                               wire:model.defer="pricingData.{{ $activePricingTab }}.{{ $service->id }}" 
                                                               class="form-control form-control-sm text-end border-primary" 
                                                               placeholder="Inherit">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" wire:click="savePricing" class="btn btn-primary" wire:loading.attr="disabled">
                        <span wire:loading wire:target="savePricing" class="spinner-border spinner-border-sm me-1"></span>
                        Save All Prices
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ======== GLOBAL ADD SERVICE MODAL ======== --}}
    <div wire:ignore.self class="modal fade" id="addServiceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title">Create New Global Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit.prevent="saveService">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Service Category</label>
                            <select wire:model.live="serviceCategory" class="form-select border-primary fw-bold">
                                <option value="laboratory">Laboratory</option>
                                <option value="pharmacy">Pharmacy</option>
                                <option value="radiology">Radiology</option>
                                <option value="procedure">Procedure</option>
                                <option value="consumable">Consumable</option>
                                <option value="dialysis">Dialysis</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Select Service</label>
                            <select wire:model.live="selectedServiceId" class="form-select border-primary shadow-sm" px-2>
                                <option value="">-- Choose existing service --</option>
                                @foreach($availableServices as $service)
                                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                                @endforeach
                            </select>
                            @error('selectedServiceId') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="mb-3 bg-light p-3 rounded border shadow-sm">
                            <div class="row">
                                <div class="col-md-12 mb-2">
                                    <label class="form-label small text-muted text-uppercase">Service Name</label>
                                    <div class="fw-bold">{{ $newServiceName ?: '—' }}</div>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label small text-muted text-uppercase">Service Code</label>
                                    <div class="text-dark">{{ $newServiceCode ?: '—' }}</div>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="form-label small text-muted text-uppercase">Base Price</label>
                                    <div class="text-dark">{{ $newServiceName && is_numeric($newServicePrice) ? number_format((float)$newServicePrice, 0) : '—' }}</div>
                                </div>
                                <div class="col-12 mt-2 border-top pt-2">
                                    <label class="form-label fw-bold text-primary">Custom HMO Price</label>
                                    <input type="number" wire:model.defer="newServicePrice" class="form-control form-control-lg border-primary shadow-sm" placeholder="Set price for this plan">
                                    @error('newServicePrice') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create & Register</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ======== GROUP MODAL ======== --}}
    <div wire:ignore.self class="modal fade" id="hmoGroupModalredesign" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title">{{ $isEditingGroup ? 'Edit' : 'Add' }} HMO Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit.prevent="saveGroup">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" wire:model="groupName" class="form-control" placeholder="HMO Name">
                            @error('groupName') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" wire:model="groupPhone" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" wire:model="groupEmail" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea wire:model="groupAddress" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ======== PLAN MODAL ======== --}}
    <div wire:ignore.self class="modal fade" id="hmoPlanModalredesign" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title">{{ $isEditingPlan ? 'Edit' : 'Add' }} Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit.prevent="savePlan">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Plan Name</label>
                                <input type="text" wire:model="planName" class="form-control">
                                @error('planName') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Enrollment Amt</label>
                                <input type="number" wire:model="planEnrollment" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Signup Amt</label>
                                <input type="number" wire:model="planSignup" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Max Group Size</label>
                                <input type="number" wire:model="planMax" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <div class="form-check mt-4">
                                    <input type="checkbox" wire:model="planIsInsurance" class="form-check-input" id="isInsRef2">
                                    <label class="form-check-label" for="isInsRef2">Is Insurance?</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('livewire:init', () => {
            const groupModal = new bootstrap.Modal(document.getElementById('hmoGroupModalredesign'));
            const planModal  = new bootstrap.Modal(document.getElementById('hmoPlanModalredesign'));
            const priceModal = new bootstrap.Modal(document.getElementById('hmoPricingModal'));
            const serviceModal = new bootstrap.Modal(document.getElementById('addServiceModal'));

            Livewire.on('show-group-modal', () => groupModal.show());
            Livewire.on('hide-group-modal', () => groupModal.hide());
            Livewire.on('show-plan-modal',  () => planModal.show());
            Livewire.on('hide-plan-modal',  () => planModal.hide());
            Livewire.on('show-pricing-modal', () => priceModal.show());
            Livewire.on('hide-pricing-modal', () => priceModal.hide());
            Livewire.on('show-service-modal', () => serviceModal.show());
            Livewire.on('hide-service-modal', () => serviceModal.hide());
        });
    </script>
</div>
