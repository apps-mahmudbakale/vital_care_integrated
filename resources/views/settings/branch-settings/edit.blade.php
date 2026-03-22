@extends('layouts.app')

@section('title', 'Branch Settings - ' . $branch->name)

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 mb-4">
        <span class="text-muted fw-light">Settings / Branches /</span> {{ $branch->name }} Settings
    </h4>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Override Settings for {{ $branch->name }}</h5>
            <small class="text-muted">Leave toggles as-is to inherit from system defaults.</small>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('app.settings.branches.settings.update', $branch->id) }}">
                @csrf
                @method('PUT')

                <h6 class="text-uppercase text-muted mb-3">Feature Toggles</h6>
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-primary mb-2">Clinical Services</label>
                        @foreach([
                            'show_laboratory' => 'Laboratory',
                            'show_pharmacy'   => 'Pharmacy',
                            'show_radiology'  => 'Radiology',
                            'show_ophthalmology' => 'Ophthalmology',
                            'show_dental'     => 'Dental',
                        ] as $field => $label)
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}"
                                value="1" {{ $settings->$field ?? $system->$field ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $field }}">
                                {{ $label }}
                                @if(is_null($settings->$field))
                                    <small class="text-muted">(system default)</small>
                                @endif
                            </label>
                        </div>
                        @endforeach
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-primary mb-2">Patient Management</label>
                        @foreach([
                            'show_admission'    => 'Admission',
                            'show_appointments' => 'Appointments',
                        ] as $field => $label)
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}"
                                value="1" {{ $settings->$field ?? $system->$field ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $field }}">
                                {{ $label }}
                                @if(is_null($settings->$field))
                                    <small class="text-muted">(system default)</small>
                                @endif
                            </label>
                        </div>
                        @endforeach
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-primary mb-2">Operations & Systems</label>
                        @foreach([
                            'show_billing'  => 'Billing',
                            'auto_checkin'  => 'Auto Check-in',
                            'ris_mode_enabled' => 'Standalone RIS Mode',
                        ] as $field => $label)
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}"
                                value="1" {{ $settings->$field ?? $system->$field ? 'checked' : '' }}>
                            <label class="form-check-label" for="{{ $field }}">
                                {{ $label }}
                                @if(is_null($settings->$field))
                                    <small class="text-muted">(system default)</small>
                                @endif
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label" for="clinic_type">Clinic Type</label>
                        <select class="form-select" id="clinic_type" name="clinic_type">
                            <option value="">— Inherit from system —</option>
                            @foreach([
                                'diagnostic_center' => 'Diagnostic Center',
                                'dialysis_center'   => 'Dialysis Center',
                                'eye_clinic'        => 'Eye Clinic',
                                'full_hospital'     => 'Full Hospital',
                                'general'           => 'General Practice',
                            ] as $val => $label)
                            <option value="{{ $val }}" {{ ($settings->clinic_type ?? '') === $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-2">
                    <button type="submit" class="btn btn-primary me-2">Save Branch Settings</button>
                    <a href="{{ route('app.settings.branches.index') }}" class="btn btn-label-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
