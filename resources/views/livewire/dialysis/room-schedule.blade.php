<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Room &amp; Schedule</h5>
        @can('update-dialysis')
        <button class="btn btn-sm btn-primary" wire:click="save" wire:loading.attr="disabled">
            <i class="ti tabler-device-floppy me-1"></i> Save
        </button>
        @endcan
    </div>
    <div class="card-body">
        @can('update-dialysis')
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Station</label>
                <select wire:model="station_id" class="form-select @error('station_id') is-invalid @enderror">
                    <option value="">— Select Station —</option>
                    @foreach($stations as $station)
                    <option value="{{ $station->id }}">{{ $station->label }}</option>
                    @endforeach
                </select>
                @error('station_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Machine</label>
                <select wire:model="machine_id" class="form-select @error('machine_id') is-invalid @enderror">
                    <option value="">— None —</option>
                    @foreach($machines as $machine)
                    <option value="{{ $machine->id }}">{{ $machine->label }}</option>
                    @endforeach
                </select>
                @error('machine_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Start</label>
                <input type="datetime-local" wire:model="scheduled_start" class="form-control @error('scheduled_start') is-invalid @enderror">
                @error('scheduled_start') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">End</label>
                <input type="datetime-local" wire:model="scheduled_end" class="form-control @error('scheduled_end') is-invalid @enderror">
                @error('scheduled_end') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
        @else
        <div class="row g-3">
            <div class="col-md-3"><strong>Station:</strong> {{ $dialysisSession->station?->name ?? '—' }}</div>
            <div class="col-md-3"><strong>Machine:</strong> {{ $dialysisSession->machine?->serial_no ?? '—' }}</div>
            <div class="col-md-3"><strong>Start:</strong> {{ $dialysisSession->scheduled_start?->format('d M Y H:i') ?? '—' }}</div>
            <div class="col-md-3"><strong>End:</strong> {{ $dialysisSession->scheduled_end?->format('d M Y H:i') ?? '—' }}</div>
        </div>
        @endcan
    </div>
</div>
