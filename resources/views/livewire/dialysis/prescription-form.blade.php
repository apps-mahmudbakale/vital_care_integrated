<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Prescription</h5>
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
                <label class="form-label">Dialyzer Make</label>
                <input type="text" wire:model="dialyzer_make" class="form-control" value="Nipro">
            </div>
            <div class="col-md-3">
                <label class="form-label">Dialyzer Model</label>
                <input type="text" wire:model="dialyzer_model" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Base Sodium (mEq/L)</label>
                <input type="number" step="0.01" wire:model="base_sodium_level" class="form-control">
                @error('base_sodium_level') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Base Bicarb (mEq/L)</label>
                <input type="number" step="0.01" wire:model="base_bicarb_level" class="form-control">
                @error('base_bicarb_level') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">BFR</label>
                <input type="text" wire:model="bfr" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">DFR</label>
                <input type="text" wire:model="dfr" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Dialysate Bath</label>
                <input type="text" wire:model="dialysate_bath" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Dry Weight (kg)</label>
                <input type="number" step="0.01" wire:model="weight" class="form-control">
                @error('weight') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Duration</label>
                <input type="text" wire:model="duration" class="form-control" placeholder="e.g. 4 hours">
            </div>
            <div class="col-md-3">
                <label class="form-label">Primary Access</label>
                <select wire:model="primary_access" class="form-select">
                    <option value="">— Select —</option>
                    <option value="cvc">Central venous catheter</option>
                    <option value="avf">Arteriovenous fistula</option>
                    <option value="avg">Arteriovenous graft</option>
                    <option value="pdc">Peritoneal dialysis catheter</option>
                </select>
                @error('primary_access') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label">Needle Gauge</label>
                <input type="text" wire:model="needle_gauge" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Heparin Bolus</label>
                <input type="text" wire:model="heparin_bolus" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Heparin Maintenance</label>
                <input type="text" wire:model="heparin_maint" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Heparin Stop Time</label>
                <input type="text" wire:model="heparin_stop_time" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Auto Flow</label>
                <input type="text" wire:model="auto_flow" class="form-control" value="1.5x">
            </div>
            <div class="col-md-3">
                <label class="form-label">UF Profiling</label>
                <input type="text" wire:model="uf_profiling" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sodium Variation System</label>
                <input type="text" wire:model="sodium_variation_system" class="form-control">
            </div>
            <div class="col-md-12">
                <label class="form-label">Justification</label>
                <textarea wire:model="justification" class="form-control" rows="2"></textarea>
            </div>
        </div>
        @else
        <p class="text-muted mb-0">You do not have permission to edit the prescription.</p>
        @endcan
    </div>
</div>
