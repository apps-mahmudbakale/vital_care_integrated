<div>
    <form wire:submit.prevent="save">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">{{ $enrollmentId ? 'Edit Antenatal Enrollment' : 'New Antenatal Enrollment' }}</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Patient</label>
                        <input type="text" class="form-control" wire:model.live.debounce.300ms="patientSearch"
                               placeholder="Type name or hospital number..." {{ $enrollmentId ? 'readonly' : '' }}>
                        <input type="hidden" wire:model="patientId">
                        @error('patientId') <span class="text-danger small">{{ $message }}</span> @enderror

                        @if(count($patients))
                            <div class="list-group position-absolute z-3 w-50">
                                @foreach($patients as $match)
                                    <button type="button" class="list-group-item list-group-item-action"
                                            wire:click="selectPatient({{ $match->id }})">
                                        {{ $match->user?->FullName() }} ({{ $match->hospital_no }})
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Package</label>
                        <select class="form-select" wire:model="selectedPackageId">
                            <option value="">Select package...</option>
                            @foreach($packages as $package)
                                <option value="{{ $package->id }}">{{ $package->name }} — ₦{{ number_format($package->price, 2) }}</option>
                            @endforeach
                        </select>
                        @error('selectedPackageId') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-control" wire:model="startDate">
                        @error('startDate') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">LMP</label>
                        <input type="date" class="form-control" wire:model="lmp">
                        @error('lmp') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Gravida</label>
                        <select class="form-select" wire:model="gravida">
                            <option value="">Select...</option>
                            @foreach(\App\Models\AntenatalEnrollment::gravidaOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('gravida') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Parity</label>
                        <select class="form-select" wire:model="parity">
                            <option value="">Select...</option>
                            @foreach(\App\Models\AntenatalEnrollment::parityOptions() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('parity') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Current Pregnancy</label>
                        <select class="form-select" wire:model="currentPregnancy">
                            <option value="">Select...</option>
                            @foreach(\App\Models\AntenatalEnrollment::CURRENT_PREGNANCY_LABELS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('currentPregnancy') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Alive</label>
                        <input type="number" min="0" class="form-control" wire:model="alive">
                        @error('alive') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Miscarriage</label>
                        <input type="number" min="0" class="form-control" wire:model="miscarriage">
                        @error('miscarriage') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label">Indication / Comments</label>
                        <textarea class="form-control" rows="2" wire:model="indication"></textarea>
                        @error('indication') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('app.antenatal-enrollments.index') }}" class="btn btn-label-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    {{ $enrollmentId ? 'Save Changes' : 'Enroll Patient' }}
                </button>
            </div>
        </div>
    </form>
</div>
