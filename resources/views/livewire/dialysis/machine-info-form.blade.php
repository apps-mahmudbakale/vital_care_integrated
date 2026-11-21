<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Machine Information</h5>
        @can('update-dialysis')
        <button class="btn btn-sm btn-primary" wire:click="save" wire:loading.attr="disabled">
            <i class="ti tabler-device-floppy me-1"></i> Save
        </button>
        @endcan
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Machine</label>
                <select wire:model="machine_id" class="form-select">
                    <option value="">— Select —</option>
                    @foreach($machines as $machine)
                    <option value="{{ $machine->id }}">{{ $machine->label }}</option>
                    @endforeach
                </select>
                @error('machine_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-4">
                <label class="form-label">Machine Conductivity</label>
                <input type="text" wire:model="machine_conductivity" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Manual Conductivity</label>
                <input type="text" wire:model="manual_conductivity" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">Machine Temperature</label>
                <input type="text" wire:model="machine_temperature" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">pH</label>
                <input type="text" wire:model="ph" class="form-control">
            </div>
            <div class="col-md-12">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" wire:model="alarms_test_passed" id="alarms_test_passed">
                    <label class="form-check-label" for="alarms_test_passed">Alarms test passed</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" wire:model="pressure_holding_test_passed" id="pressure_holding_test_passed">
                    <label class="form-check-label" for="pressure_holding_test_passed">Pressure holding test passed</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" wire:model="recirculation_performed" id="recirculation_performed">
                    <label class="form-check-label" for="recirculation_performed">Recirculation performed</label>
                </div>
            </div>
        </div>
        @else
        <p class="text-muted mb-0">You do not have permission to edit machine information.</p>
        @endcan
    </div>
</div>
