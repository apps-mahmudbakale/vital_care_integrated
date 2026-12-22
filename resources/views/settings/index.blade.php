@extends('layouts.app')

@section('title', 'System Settings')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="py-3 mb-4"><span class="text-muted fw-light">System /</span> Settings</h4>

        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="POST" action="{{ route('app.settings.update') }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="section" value="general">

                            <!-- General Settings -->
                            <div class="row mb-4">
                                <h5 class="mb-3">General Settings</h5>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="system_name">System Name</label>
                                    <input type="text" class="form-control" id="system_name" name="system_name" value="{{ $settings->system_name }}">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="system_logo">System Logo</label>
                                    <input type="file" class="form-control" id="system_logo" name="system_logo">
                                    @if($settings->system_logo)
                                        <div class="mt-2">
                                            <img src="{{ asset($settings->system_logo) }}" alt="System Logo" height="50">
                                        </div>
                                    @endif
                                </div>

                                @if($settings->ris_mode_enabled)
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="ris_logo">RIS Standalone Logo <small class="text-muted">(used on RIS reports)</small></label>
                                    <input type="file" class="form-control" id="ris_logo" name="ris_logo">
                                    @if($settings->ris_logo)
                                        <div class="mt-2">
                                            <img src="{{ asset($settings->ris_logo) }}" alt="RIS Logo" height="50">
                                        </div>
                                    @else
                                        <div class="form-text">Falls back to system logo if not set.</div>
                                    @endif
                                </div>
                                @endif

                                <div class="col-md-12 mb-3">
                                    <label class="form-label" for="system_address">Address</label>
                                    <textarea class="form-control" id="system_address" name="system_address" rows="2">{{ $settings->system_address }}</textarea>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="system_email">System Email</label>
                                    <input type="email" class="form-control" id="system_email" name="system_email" value="{{ $settings->system_email }}">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="system_phone">Hotline / Phone</label>
                                    <input type="text" class="form-control" id="system_phone" name="system_phone" value="{{ $settings->system_phone }}">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="hospital_number_prefix">Hospital Number Prefix</label>
                                    <input type="text" class="form-control" id="hospital_number_prefix" name="hospital_number_prefix" value="{{ $settings->hospital_number_prefix }}">
                                </div>
                                
                                <!-- Clinic Type -->
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="clinic_type">Clinic Type</label>
                                    <select class="form-select" id="clinic_type" name="clinic_type">
                                        <option value="diagnostic_center" {{ $settings->clinic_type == 'diagnostic_center' ? 'selected' : '' }}>Diagnostic Center</option>
                                        <option value="dialysis_center" {{ $settings->clinic_type == 'dialysis_center' ? 'selected' : '' }}>Dialysis Center</option>
                                        <option value="eye_clinic" {{ $settings->clinic_type == 'eye_clinic' ? 'selected' : '' }}>Eye Clinic</option>
                                        <option value="full_hospital" {{ $settings->clinic_type == 'full_hospital' ? 'selected' : '' }}>Full Hospital</option>
                                        <option value="general" {{ $settings->clinic_type == 'general' ? 'selected' : '' }}>General Practice</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                     <label class="form-label d-block">&nbsp;</label>
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" id="auto_checkin" name="auto_checkin" value="1" {{ $settings->auto_checkin ? 'checked' : '' }}>
                                        <label class="form-check-label" for="auto_checkin">Auto Check-in</label>
                                    </div>
                                     <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" id="insurance_billers" name="insurance_billers" value="1" {{ $settings->insurance_billers ? 'checked' : '' }}>
                                        <label class="form-check-label" for="insurance_billers">Insurance Billers</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2">
                                <button type="submit" class="btn btn-primary">Save General Settings</button>
                            </div>
                        </form>

                        <hr class="my-4">

                        <form method="POST" action="{{ route('app.settings.update') }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="section" value="toggles">

                            <!-- Feature Toggles -->
                            @php $featureUnlocked = \App\Services\LicenseService::isFeatureUnlocked(); @endphp

                            <div class="position-relative">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <h5 class="mb-0">Feature Toggles</h5>
                                    @role('admin|super-admin')
                                    @if(!$featureUnlocked)
                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#featureUnlockModal">
                                        <i class="ti tabler-lock me-1"></i>Unlock Feature Toggles
                                    </button>
                                    @endif
                                    @endrole
                                </div>

                                {{-- Blur overlay when locked --}}
                                <div id="feature-toggles-wrapper" style="{{ !$featureUnlocked ? 'filter: blur(4px); pointer-events: none; user-select: none;' : '' }}">
                                    <div class="row">
                                        <!-- Clinical Services -->
                                        <div class="col-md-4 mb-4">
                                            <label class="form-label fw-bold text-primary mb-2">Clinical Services</label>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_laboratory" name="show_laboratory" value="1" {{ $settings->show_laboratory ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_laboratory">Laboratory</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_pharmacy" name="show_pharmacy" value="1" {{ $settings->show_pharmacy ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_pharmacy">Pharmacy</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_radiology" name="show_radiology" value="1" {{ $settings->show_radiology ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_radiology">Radiology</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_opticals" name="show_opticals" value="1" {{ $settings->show_opticals ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_opticals">Opticals</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_ophthalmology" name="show_ophthalmology" value="1" {{ $settings->show_ophthalmology ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_ophthalmology">Ophthalmology</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_dental" name="show_dental" value="1" {{ $settings->show_dental ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_dental">Dental</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_antenatal" name="show_antenatal" value="1" {{ $settings->show_antenatal ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_antenatal">Antenatal</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_dialysis" name="show_dialysis" value="1" {{ $settings->show_dialysis ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_dialysis">Dialysis</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_medical_reports" name="show_medical_reports" value="1" {{ $settings->show_medical_reports ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_medical_reports">Medical Reports</label>
                                            </div>
                                        </div>

                                        <!-- Patient Management -->
                                        <div class="col-md-4 mb-4">
                                            <label class="form-label fw-bold text-primary mb-2">Patient Management</label>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_patients" name="show_patients" value="1" {{ $settings->show_patients ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_patients">Patients</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_admission" name="show_admission" value="1" {{ $settings->show_admission ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_admission">Admission</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_appointments" name="show_appointments" value="1" {{ $settings->show_appointments ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_appointments">Appointments</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_video_call" name="show_video_call" value="1" {{ $settings->show_video_call ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_video_call">Video Consultations</label>
                                            </div>
                                        </div>

                                        <!-- Operations & Admin -->
                                        <div class="col-md-4 mb-4">
                                            <label class="form-label fw-bold text-primary mb-2">Operations & Admin</label>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_billing" name="show_billing" value="1" {{ $settings->show_billing ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_billing">Billing</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_reports" name="show_reports" value="1" {{ $settings->show_reports ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_reports">Reports</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="ris_mode_enabled" name="ris_mode_enabled" value="1" {{ $settings->ris_mode_enabled ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="ris_mode_enabled">Standalone RIS Mode</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_hr" name="show_hr" value="1" {{ $settings->show_hr ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_hr">HR Module</label>
                                            </div>
                                            <div class="form-check form-switch mb-2">
                                                <input class="form-check-input" type="checkbox" id="show_branches" name="show_branches" value="1" {{ $settings->show_branches ? 'checked' : '' }} {{ !$featureUnlocked ? 'disabled' : '' }}>
                                                <label class="form-check-label" for="show_branches">Multi-Branch</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Lock overlay shown when locked --}}
                                @if(!$featureUnlocked)
                                <div class="position-absolute top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center rounded" style="background: rgba(255,255,255,0.4); backdrop-filter: blur(2px); z-index: 10;">
                                    <div class="text-center">
                                        <i class="ti tabler-lock" style="font-size: 2.5rem; color: #696cff;"></i>
                                        <p class="mt-2 mb-3 fw-semibold">Feature toggles are locked</p>
                                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#featureUnlockModal">
                                            Enter Access Key to Unlock
                                        </button>
                                    </div>
                                </div>
                                @endif
                            </div>

                            <div class="mt-2">
                                <button type="submit" class="btn btn-primary me-2" {{ !$featureUnlocked ? 'disabled' : '' }}>Save changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-6 mb-6">
            <div class="col-md-6">
                <livewire:settings.department-manager />
            </div>
            <div class="col-md-6">
                <livewire:settings.vital-reference-manager />
            </div>
        </div>

        <div class="row g-6">
            <div class="col-md-6">
                <livewire:settings.cash-point-manager />
            </div>
            <div class="col-md-6">
                <livewire:settings.payment-method-manager />
            </div>
        </div>

        <div class="row g-6 mt-4">
            <div class="col-md-12">
               
            </div>
        </div>
        <h2 class="mt-4 mb-3">Tariffs</h2>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 mb-4">
            @if($settings->show_admission)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Admissions</h5>
                            <p class="card-text text-muted small">Manage Wards, Beds, Routes for Fluid Chart</p>
                        </div>
                        <a href="{{ route('app.settings.admissions') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Consultation</h5>
                            <p class="card-text text-muted small">Configure Consultation Locations, Manage Specialties, Documentation Templates</p>
                        </div>
                        <a href="{{ route('app.settings.consultation') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @if($settings->show_pharmacy)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Pharmacy</h5>
                            <p class="card-text text-muted small">Manage Pharmacy Items, Pricing, Stock</p>
                        </div>
                        <a href="{{ route('app.settings.pharmacy') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @if($settings->show_pharmacy)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Consumables</h5>
                            <p class="card-text text-muted small">Manage Consumables Items, Pricing, Stock</p>
                        </div>
                        <a href="{{ route('app.settings.consumables') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @if($settings->show_radiology)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Radiology</h5>
                            <p class="card-text text-muted small">Manage Radiology Items, Pricing, Stock</p>
                        </div>
                        <a href="{{ route('app.settings.radiology') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @if($settings->show_laboratory)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Laboratory</h5>
                            <p class="card-text text-muted small">Manage Laboratory Items, Pricing, Stock</p>
                        </div>
                        <a href="{{ route('app.settings.lab') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Procedures</h5>
                            <p class="card-text text-muted small">Manage Procedures, Pricing, Templates</p>
                        </div>
                        <a href="{{ route('app.settings.procedure') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @if($settings->show_antenatal)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Antenatal</h5>
                            <p class="card-text text-muted small">Manage ANC Packages, Pricing</p>
                        </div>
                        <a href="{{ route('app.settings.antenatal') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @if($settings->show_dialysis)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Dialysis</h5>
                            <p class="card-text text-muted small">Manage Dialysis Packages, Pricing, Services</p>
                        </div>
                        <a href="{{ route('app.settings.dialysis') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @if($settings->show_ophthalmology)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Ophthalmology</h5>
                            <p class="card-text text-muted small">Manage Ophthalmology Services, Procedures, Pricing</p>
                        </div>
                        <a href="{{ route('app.settings.ophthalmology') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @if($settings->show_dental)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Dental</h5>
                            <p class="card-text text-muted small">Manage Dental Services, Procedures, Pricing</p>
                        </div>
                        <a href="{{ route('app.settings.dental') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @role('super-admin')
            @if(app(App\Settings\SystemSettings::class)->show_branches)
            <div class="col">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="mb-auto">
                            <h5 class="card-title mb-1">Branches</h5>
                            <p class="card-text text-muted small">Manage hospital branches, codes, and prefixes</p>
                        </div>
                        <a href="{{ route('app.settings.branches.index') }}" class="btn btn-primary w-100 mt-3 waves-effect waves-light">Open</a>
                    </div>
                </div>
            </div>
            @endif
            @endrole
        </div>

    <h2 class="mt-4">HMO & Insurance Plans</h2>
    <div class="row g-4 mb-6">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div>
                        <h5 class="mb-1">Billing Plans & Service Pricing</h5>
                        <p class="text-muted small mb-0">Manage HMO plans, private/self-pay, and per-plan service pricing. Copy, edit, import and export pricelist per plan.</p>
                    </div>
                    <a href="{{ route('app.settings.plans.index') }}" class="btn btn-primary waves-effect waves-light text-nowrap">
                        <i class="ti tabler-building-bank me-1"></i> Manage Plans
                    </a>
                </div>
            </div>
        </div>
    </div>

{{-- Feature Unlock Modal --}}
<div class="modal fade" id="featureUnlockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="ti tabler-lock me-2"></i>Unlock Feature Toggles</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small mb-3">Enter your access key to unlock feature toggles for 2 hours.</p>
                <div id="unlock-error" class="alert alert-danger d-none mb-3"></div>
                <input type="password" id="unlock-key-input" class="form-control" placeholder="Access key" autofocus>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="unlock-submit-btn">
                    <i class="ti tabler-lock-open me-1"></i>Unlock
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('unlock-submit-btn')?.addEventListener('click', function () {
    const key = document.getElementById('unlock-key-input').value;
    const errEl = document.getElementById('unlock-error');
    errEl.classList.add('d-none');

    fetch('{{ route("app.license.unlock") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ access_key: key })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            errEl.textContent = data.message || 'Invalid access key.';
            errEl.classList.remove('d-none');
        }
    })
    .catch(() => {
        errEl.textContent = 'Something went wrong. Try again.';
        errEl.classList.remove('d-none');
    });
});

document.getElementById('unlock-key-input')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') document.getElementById('unlock-submit-btn').click();
});
</script>

@endsection
