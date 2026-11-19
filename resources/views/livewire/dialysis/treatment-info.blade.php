<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h5 class="card-title mb-0">Treatment Information</h5>
        <div class="d-flex gap-2">
            <div class="btn-group" role="group">
                @foreach($types as $key => $label)
                <button type="button" class="btn btn-sm {{ $type === $key ? 'btn-primary' : 'btn-label-secondary' }}"
                    wire:click="switchType('{{ $key }}')">
                    {{ $label }}
                    @if($existing->has($key)) <i class="ti tabler-check ms-1"></i> @endif
                </button>
                @endforeach
            </div>
            @can('update-dialysis')
            <button class="btn btn-sm btn-primary" wire:click="save" wire:loading.attr="disabled">
                <i class="ti tabler-device-floppy me-1"></i> Save
            </button>
            @endcan
        </div>
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Weight (kg)</label>
                <input type="number" step="0.01" wire:model="weight" class="form-control">
                @error('weight') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Systolic</label>
                <input type="number" step="0.01" wire:model="systolic" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Diastolic</label>
                <input type="number" step="0.01" wire:model="diastolic" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Pulse</label>
                <input type="number" step="0.01" wire:model="pulse" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Temperature</label>
                <input type="number" step="0.01" wire:model="temperature" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Respiration</label>
                <input type="number" step="0.01" wire:model="respiration" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label">Complaints</label>
                <input type="text" wire:model="complaints" class="form-control">
            </div>
            <div class="col-md-12">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" wire:model="access_check_performed" id="access_check_performed">
                    <label class="form-check-label" for="access_check_performed">Access check performed</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" wire:model="patent" id="patent">
                    <label class="form-check-label" for="patent">Access patent</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" wire:model="blood_drawn" id="blood_drawn">
                    <label class="form-check-label" for="blood_drawn">Blood drawn</label>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Last Post Weight</label>
                <input type="number" step="0.01" wire:model="last_post_weight" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Goal</label>
                <input type="text" wire:model="goal" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Bolus</label>
                <input type="text" wire:model="bolus" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Clotting Time</label>
                <input type="text" wire:model="clotting_time" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Actual Kt/V</label>
                <input type="text" wire:model="actual_ktv" class="form-control">
            </div>
        </div>
        @else
        <p class="text-muted mb-0">You do not have permission to edit treatment information.</p>
        @endcan
    </div>
</div>
