<div>
    <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">HMO Groups & Plans</h5>
            <div class="d-flex align-items-center gap-2">
                <button wire:click="createGroup" class="btn btn-primary btn-sm">
                    <i class="ti tabler-plus me-1"></i> Add Group
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-5 border-end">
                    <h6 class="mb-3">Groups</h6>
                    <div class="list-group">
                        @foreach($groups as $group)
                            <button wire:click="selectGroup({{ $group->id }})" 
                                class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $selectedGroupId == $group->id ? 'active' : '' }}">
                                <span>{{ $group->name }}</span>
                                <div class="btn-group">
                                    <span wire:click.stop="editGroup({{ $group->id }})" class="text-info me-2"><i class="ti tabler-edit"></i></span>
                                    <span onclick="confirm('Delete group and all its plans?') || event.stopImmediatePropagation()" wire:click.stop="deleteGroup({{ $group->id }})" class="text-danger"><i class="ti tabler-trash"></i></span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Plans {{ $selectedGroupId ? 'for ' . $groups->where('id', $selectedGroupId)->first()->name : '' }}</h6>
                        @if($selectedGroupId)
                            <button wire:click="createPlan" class="btn btn-label-primary btn-sm">
                                <i class="ti tabler-plus me-1"></i> Add Plan
                            </button>
                        @endif
                    </div>
                    
                    @if($selectedGroupId)
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Insurance</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $selGroup = $groups->where('id', $selectedGroupId)->first(); @endphp
                                    @forelse($selGroup->plans as $plan)
                                        <tr>
                                            <td>{{ $plan->name }}</td>
                                            <td>{{ $plan->is_insurance ? 'Yes' : 'No' }}</td>
                                            <td class="text-end">
                                                <div class="d-flex justify-content-end gap-1">
                                                    <button wire:click="editPlan({{ $plan->id }})" class="btn btn-sm btn-icon btn-label-info">
                                                        <i class="ti tabler-edit"></i>
                                                    </button>
                                                    <button onclick="confirm('Are you sure?') || event.stopImmediatePropagation()" wire:click="deletePlan({{ $plan->id }})" class="btn btn-sm btn-icon btn-label-danger">
                                                        <i class="ti tabler-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-3">No plans found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-5">
                            <i class="ti tabler-arrow-left d-block mb-2 icon-lg"></i>
                            Select a group to see plans
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Group Modal -->
    <div wire:ignore.self class="modal fade" id="hmoGroupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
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
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Plan Modal -->
    <div wire:ignore.self class="modal fade" id="hmoPlanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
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
                                    <input type="checkbox" wire:model="planIsInsurance" class="form-check-input" id="isInsRef">
                                    <label class="form-check-label" for="isInsRef">Is Insurance?</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('livewire:init', () => {
            const groupModal = new bootstrap.Modal(document.getElementById('hmoGroupModal'));
            const planModal = new bootstrap.Modal(document.getElementById('hmoPlanModal'));
            
            Livewire.on('show-group-modal', () => groupModal.show());
            Livewire.on('hide-group-modal', () => groupModal.hide());
            Livewire.on('show-plan-modal', () => planModal.show());
            Livewire.on('hide-plan-modal', () => planModal.hide());
        });
    </script>
</div>
