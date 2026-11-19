<div>
    <div class="row">
        <div class="col-12">
            @if(session()->has('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Antenatal Enrollment</h5>
                    @if(!$activeEnrollment)
                        <button type="button" class="btn btn-primary" wire:click="$set('showEnrollmentModal', true)">
                            <i class="ti tabler-plus me-1"></i> Enroll in Package
                        </button>
                    @else
                         <button type="button" class="btn btn-label-warning" wire:click="$set('showEnrollmentModal', true)">
                            <i class="ti tabler-refresh me-1"></i> Change Package
                        </button>
                    @endif
                </div>
                <div class="card-body">
                    @if($activeEnrollment)
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="avatar avatar-lg me-3">
                                        <span class="avatar-initial rounded bg-label-primary"><i class="ti tabler-heart-bolt ti-md"></i></span>
                                    </div>
                                    <div>
                                        <h6 class="mb-0">Current Package: {{ $activeEnrollment->package->name }}</h6>
                                        <small class="text-muted">Enrolled on {{ $activeEnrollment->start_date->format('M d, Y') }}</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-end">
                                @if($packagePaid)
                                    <span class="badge bg-label-success">Active Enrollment</span>
                                    <span class="badge bg-label-success ms-2">Paid</span>
                                @else
                                    <span class="badge bg-label-warning">Active Enrollment</span>
                                    <span class="badge bg-label-danger ms-2">Pending Payment</span>
                                @endif
                            </div>
                        </div>

                        @if(!$packagePaid)
                            <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
                                <span class="alert-icon text-warning me-2">
                                    <i class="ti tabler-alert-triangle ti-xs"></i>
                                </span>
                                <div>
                                    <strong>Payment Required:</strong> This patient is enrolled, but the package hasn't been paid for yet. Coverage will not be applied to services until the package is fully paid.
                                </div>
                            </div>
                        @endif

                        <h6 class="mb-3 mt-4">Clinical Information</h6>
                        <div class="row mb-4 bg-label-secondary p-3 rounded mx-0">
                            <div class="col-sm-4 col-6 mb-3">
                                <strong class="text-heading d-block">LMP</strong>
                                <span>{{ $activeEnrollment->lmp ? $activeEnrollment->lmp->format('M d, Y') : 'N/A' }}</span>
                            </div>
                            <div class="col-sm-4 col-6 mb-3">
                                <strong class="text-heading d-block">Gravida / Parity</strong>
                                <span>{{ $activeEnrollment->gravida ?? 'N/A' }} / {{ $activeEnrollment->parity ?? 'N/A' }}</span>
                            </div>
                            <div class="col-sm-4 col-6 mb-3">
                                <strong class="text-heading d-block">Current Pregnancy</strong>
                                <span>{{ $activeEnrollment->current_pregnancy ?: 'N/A' }}</span>
                            </div>
                            <div class="col-sm-4 col-6 mb-3 mb-sm-0">
                                <strong class="text-heading d-block">Alive / Miscarriage</strong>
                                <span>{{ $activeEnrollment->alive ?? 'N/A' }} / {{ $activeEnrollment->miscarriage ?? 'N/A' }}</span>
                            </div>
                            <div class="col-sm-8 col-12">
                                <strong class="text-heading d-block">Indication / Comments</strong>
                                <span>{{ $activeEnrollment->indication ?: 'N/A' }}</span>
                            </div>
                        </div>

                        <h6 class="mb-3">Package Content & Usage</h6>
                        <div class="table-responsive border rounded">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Service</th>
                                        <th>Type</th>
                                        <th>Limit</th>
                                        <th>Used</th>
                                        <th>Remaining</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($usageData as $item)
                                        <tr>
                                            <td><span class="fw-medium">{{ $item['name'] }}</span></td>
                                            <td><span class="text-capitalize">{{ $item['type'] }}</span></td>
                                            <td>
                                                @if($item['limit'])
                                                    {{ $item['limit'] }}x
                                                @else
                                                    <span class="badge bg-label-success">Unlimited</span>
                                                @endif
                                            </td>
                                            <td>{{ $item['used'] }}</td>
                                            <td>{{ $item['remaining'] }}</td>
                                            <td>
                                                @if($item['limit'] && $item['used'] >= $item['limit'])
                                                    <span class="badge bg-label-danger">Limit Reached</span>
                                                @else
                                                    <span class="badge bg-label-success">Available</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <livewire:patients.antenatal-notes :enrollment="$activeEnrollment" />
                    @else
                        <div class="text-center py-5">
                            <i class="ti tabler-medical-cross-off ti-lg text-muted mb-3"></i>
                            <p class="text-muted">This patient is not currently enrolled in any Antenatal package.</p>
                            <button type="button" class="btn btn-primary" wire:click="$set('showEnrollmentModal', true)">
                                Enroll Now
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Enrollment Modal -->
    <div class="modal fade @if($showEnrollmentModal) show @endif" style="@if($showEnrollmentModal) display: block; background: rgba(0,0,0,0.5); @endif" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Select Antenatal Package</h5>
                    <button type="button" class="btn-close" wire:click="$set('showEnrollmentModal', false)"></button>
                </div>
                <form wire:submit.prevent="enroll">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12 mt-2">
                                <h6 class="fw-medium mb-1">Clinical Information</h6>
                            </div>
                            <div class="col-md-6 mt-2">
                                <label class="form-label">LMP</label>
                                <input type="date" class="form-control" wire:model="lmp">
                                @error('lmp') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-3 col-6 mt-2">
                                <label class="form-label">Gravida</label>
                                <select class="form-select" wire:model="gravida">
                                    <option value="">Select...</option>
                                    @foreach(\App\Models\AntenatalEnrollment::gravidaOptions() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('gravida') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-3 col-6 mt-2">
                                <label class="form-label">Parity</label>
                                <select class="form-select" wire:model="parity">
                                    <option value="">Select...</option>
                                    @foreach(\App\Models\AntenatalEnrollment::parityOptions() as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('parity') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-6 mt-2">
                                <label class="form-label">Current Pregnancy</label>
                                <select class="form-select" wire:model="current_pregnancy">
                                    <option value="">Select...</option>
                                    @foreach(\App\Models\AntenatalEnrollment::CURRENT_PREGNANCY_LABELS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('current_pregnancy') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-3 col-6 mt-2">
                                <label class="form-label">Alive</label>
                                <input type="number" class="form-control" wire:model="alive" min="0">
                                @error('alive') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-md-3 col-6 mt-2">
                                <label class="form-label">Miscarriage</label>
                                <input type="number" class="form-control" wire:model="miscarriage" min="0">
                                @error('miscarriage') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-12 mt-2">
                                <label class="form-label">Indication / Comments</label>
                                <textarea class="form-control" wire:model="indication" rows="2"></textarea>
                                @error('indication') <span class="text-danger small">{{ $message }}</span> @enderror
                            </div>

                            <div class="col-12 mt-4">
                                <h6 class="fw-medium mb-1">Select Package</h6>
                            </div>
                            @foreach($packages as $package)
                                <div class="col-12">
                                    <div class="form-check custom-option custom-option-basic border rounded p-3 @if($selectedPackageId == $package->id) border-primary @endif">
                                        <label class="form-check-label custom-option-content" for="package{{ $package->id }}">
                                            <input class="form-check-input" type="radio" wire:model="selectedPackageId" value="{{ $package->id }}" id="package{{ $package->id }}">
                                            <span class="custom-option-header mb-1">
                                                <span class="h6 mb-0">{{ $package->name }}</span>
                                                <span class="text-primary fw-medium">{{ number_format($package->price, 2) }}</span>
                                            </span>
                                            <span class="custom-option-body">
                                                <small class="text-muted">{{ $package->description ?: 'No description available.' }}</small>
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @error('selectedPackageId') <span class="text-danger small mt-2 d-block">{{ $message }}</span> @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" wire:click="$set('showEnrollmentModal', false)">Cancel</button>
                        <button type="submit" class="btn btn-primary">Confirm Enrollment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
