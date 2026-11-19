<div>
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">{{ $visit ? 'Visit #' . $visit->visit_no : 'New Antenatal Visit' }}</h5>
                <small class="text-muted">{{ $enrollment->patient?->user?->FullName() ?? 'Patient' }} · {{ $enrollment->enrollment_no }}</small>
            </div>
            <a href="{{ route('app.antenatal-enrollments.show', $enrollment) }}" class="btn btn-sm btn-label-secondary">Back to profile</a>
        </div>

        <div class="card-body">
            <ul class="nav nav-pills mb-4">
                @foreach(['Vitals', 'Obstetric', 'Assessment', 'Diagnosis', 'Orders'] as $index => $label)
                    @php $step = $index + 1; @endphp
                    <li class="nav-item">
                        <button type="button" class="nav-link {{ $currentStep === $step ? 'active' : '' }}"
                                wire:click="goToStep({{ $step }})">{{ $step }}. {{ $label }}</button>
                    </li>
                @endforeach
            </ul>

            <form wire:submit.prevent="saveAndComplete">
                @if($currentStep === 1)
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Visit date</label>
                            <input type="datetime-local" class="form-control" wire:model="visit_date">
                            @error('visit_date') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Weight (kg)</label>
                            <input type="number" step="0.01" class="form-control" wire:model="weight_kg">
                            @error('weight_kg') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Systolic</label>
                            <input type="number" class="form-control" wire:model="systolic">
                            @error('systolic') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Diastolic</label>
                            <input type="number" class="form-control" wire:model="diastolic">
                            @error('diastolic') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Pulse</label>
                            <input type="number" class="form-control" wire:model="pulse">
                            @error('pulse') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Temperature (°C)</label>
                            <input type="number" step="0.01" class="form-control" wire:model="temperature">
                            @error('temperature') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>
                @endif

                @if($currentStep === 2)
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Fundal height (cm)</label>
                            <input type="number" step="0.01" class="form-control" wire:model="fundal_height_cm">
                            @error('fundal_height_cm') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Fetal heart rate</label>
                            <input type="number" class="form-control" wire:model="fetal_heart_rate">
                            @error('fetal_heart_rate') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Presentation</label>
                            <input type="text" class="form-control" wire:model="presentation">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Lie</label>
                            <input type="text" class="form-control" wire:model="lie">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Engagement</label>
                            <input type="text" class="form-control" wire:model="engagement">
                        </div>
                    </div>
                @endif

                @if($currentStep === 3)
                    <div class="mb-4">
                        <label class="form-label">Presenting complaint</label>
                        <x-trix-input id="anc_complaint" name="complaint" wire:model="complaint" />
                        @error('complaint') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Assessment</label>
                        <x-trix-input id="anc_assessment" name="assessment" wire:model="assessment" />
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Plan</label>
                        <x-trix-input id="anc_plan" name="plan" wire:model="plan" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Follow-up date</label>
                        <input type="date" class="form-control" wire:model="follow_up_date">
                    </div>
                @endif

                @if($currentStep === 4)
                    <h6 class="mb-3">Additional vital readings</h6>
                    <div class="row g-3 mb-4">
                        @foreach($vitalReferences as $reference)
                            <div class="col-md-3">
                                <label class="form-label">{{ $reference->name }}</label>
                                <input type="text" class="form-control" wire:model="vitalsData.{{ $reference->id }}">
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Diagnoses</h6>
                        <button type="button" class="btn btn-sm btn-label-primary" wire:click="addDiagnosis">Add diagnosis</button>
                    </div>
                    @foreach($diagnoses as $index => $diagnosis)
                        <div class="border rounded p-3 mb-3" wire:key="diagnosis-{{ $index }}">
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label">ICD-10</label>
                                    <input type="text" class="form-control mb-2" placeholder="Search ICD-10..."
                                           wire:model.live.debounce.300ms="icdSearch">
                                    <select class="form-select" wire:model="diagnoses.{{ $index }}.icd_10_id">
                                        <option value="">Select diagnosis...</option>
                                        @foreach($icdOptions as $option)
                                            <option value="{{ $option->id }}">{{ $option->number }} — {{ $option->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('diagnoses.' . $index . '.icd_10_id') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Status</label>
                                    <select class="form-select" wire:model="diagnoses.{{ $index }}.status">
                                        <option value="provisional">Provisional</option>
                                        <option value="final">Final</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Notes</label>
                                    <input type="text" class="form-control" wire:model="diagnoses.{{ $index }}.notes">
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" class="btn btn-sm btn-label-danger" wire:click="removeDiagnosis({{ $index }})">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                @if($currentStep === 5)
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Investigations</h6>
                        <button type="button" class="btn btn-sm btn-label-primary" wire:click="addInvestigation">Add investigation</button>
                    </div>
                    @foreach($investigations as $index => $investigation)
                        <div class="border rounded p-3 mb-3" wire:key="investigation-{{ $index }}">
                            <div class="row g-3">
                                <div class="col-md-1">
                                    <label class="form-label">Type</label>
                                    <select class="form-select" wire:model="investigations.{{ $index }}.type">
                                        <option value="lab">Lab</option>
                                        <option value="radiology">Radiology</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label">Test</label>
                                    @if(($investigation['type'] ?? 'lab') === 'radiology')
                                        <input type="text" class="form-control mb-2" placeholder="Search scan..."
                                               wire:model.live.debounce.300ms="radiologySearch">
                                        <select class="form-select" wire:model="investigations.{{ $index }}.id">
                                            <option value="">Select scan...</option>
                                            @foreach($radiologyOptions as $option)
                                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="text" class="form-control mb-2" placeholder="Search lab test..."
                                               wire:model.live.debounce.300ms="labSearch">
                                        <select class="form-select" wire:model="investigations.{{ $index }}.id">
                                            <option value="">Select test...</option>
                                            @foreach($labOptions as $option)
                                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    @error('investigations.' . $index . '.id') <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Priority</label>
                                    <input type="text" class="form-control" wire:model="investigations.{{ $index }}.priority">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Notes</label>
                                    <input type="text" class="form-control" wire:model="investigations.{{ $index }}.notes">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="button" class="btn btn-sm btn-label-danger" wire:click="removeInvestigation({{ $index }})">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0">Prescriptions</h6>
                        <button type="button" class="btn btn-sm btn-label-primary" wire:click="addPrescription">Add prescription</button>
                    </div>
                    @foreach($prescriptions as $index => $prescription)
                        <div class="border rounded p-3 mb-3" wire:key="prescription-{{ $index }}">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Drug</label>
                                    <input type="text" class="form-control mb-2" placeholder="Search drug..."
                                           wire:model.live.debounce.300ms="drugSearch">
                                    <select class="form-select mb-2" wire:model="prescriptions.{{ $index }}.drug_id">
                                        <option value="">Brand (optional)...</option>
                                        @foreach($drugOptions as $option)
                                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                                        @endforeach
                                    </select>
                                    <select class="form-select" wire:model="prescriptions.{{ $index }}.generic_name">
                                        <option value="">Or generic...</option>
                                        @foreach($genericOptions as $option)
                                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('prescriptions.' . $index) <span class="text-danger small">{{ $message }}</span> @enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Dosage</label>
                                    <input type="text" class="form-control" wire:model="prescriptions.{{ $index }}.dosage">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Frequency</label>
                                    <input type="text" class="form-control" wire:model="prescriptions.{{ $index }}.frequency">
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label">Duration</label>
                                    <input type="text" class="form-control" wire:model="prescriptions.{{ $index }}.duration">
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label">Unit</label>
                                    <input type="text" class="form-control" wire:model="prescriptions.{{ $index }}.duration_unit">
                                </div>
                                <div class="col-md-1 d-flex align-items-end">
                                    <button type="button" class="btn btn-sm btn-label-danger" wire:click="removePrescription({{ $index }})">
                                        <i class="ti tabler-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Lab location</label>
                            <select class="form-select" wire:model="lab_location_id">
                                <option value="">Default</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->key }}">{{ $location->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Scan location</label>
                            <select class="form-select" wire:model="radiology_location_id">
                                <option value="">Default</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->key }}">{{ $location->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pharmacy location</label>
                            <select class="form-select" wire:model="pharmacy_location_id">
                                <option value="">Default</option>
                                @foreach($locations as $location)
                                    <option value="{{ $location->key }}">{{ $location->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                <div class="d-flex justify-content-between mt-4">
                    <div>
                        @if($currentStep > 1)
                            <button type="button" class="btn btn-label-secondary" wire:click="previousStep">Previous</button>
                        @endif
                        <button type="button" class="btn btn-label-warning" wire:click="saveDraft">Save draft</button>
                    </div>
                    <div>
                        @if($currentStep < $totalSteps)
                            <button type="button" class="btn btn-primary" wire:click="nextStep">Next</button>
                        @else
                            <button type="submit" class="btn btn-success">
                                <i class="ti tabler-check me-1"></i> Complete visit
                            </button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
